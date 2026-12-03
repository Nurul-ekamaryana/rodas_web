<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    private function resolveRoleId(string $roleName, int $fallbackId): int
    {
        $id = DB::table('roles')
            ->whereRaw('LOWER(nama_jabatan) = ?', [strtolower($roleName)])
            ->value('id');

        return $id ? (int) $id : $fallbackId;
    }

    // --- WEB: GOOGLE SSO (ROLE ADMIN / id_jabatan = 1) ---
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        /** @var \Laravel\Socialite\Two\GoogleProvider $googleProvider */
        $googleProvider = Socialite::driver('google');
        $googleUser = $googleProvider->stateless()->user();
        $email = $googleUser->getEmail();

        if (!$email) {
            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Akun Google tidak memiliki email yang valid.']);
        }

        $cleanEmail = strtolower(trim($email));
        $adminRoleId = $this->resolveRoleId('admin', 1);
        $existingUser = User::where('email', $cleanEmail)->first();

        if ($existingUser && $existingUser->id_jabatan && (int) $existingUser->id_jabatan !== $adminRoleId) {
            return redirect()->route('admin.login')
                ->withErrors(['role' => 'Akun ini bukan role Admin Web.']);
        }

        $defaultUsername = $existingUser?->username;
        if (empty($defaultUsername)) {
            $prefix = preg_replace('/[^a-z0-9_]/', '_', Str::before($cleanEmail, '@'));
            $defaultUsername = trim((string) preg_replace('/_+/', '_', $prefix), '_') ?: 'admin_sso';
        }

        $user = User::updateOrCreate(
            ['email' => $cleanEmail],
            [
                'nama' => $existingUser?->nama ?? ($googleUser->getName() ?? $googleUser->getNickname() ?? 'Admin Google'),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'username' => $defaultUsername,
                'password' => $existingUser?->password,
                'id_jabatan' => $adminRoleId,
            ]
        );

        Auth::login($user, true);
        request()->session()->regenerate();

        if (empty($user->username) || empty($user->password)) {
            return redirect()->route('account.setup.form');
        }

        return redirect()->intended('/admin/dashboard');
    }

    public function showSetupForm()
    {
        return view('admin.lengkapi-akun', ['user' => Auth::user()]);
    }

    public function saveSetup(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users,username,' . $user->id,
            'password' => 'required|string|min:6|confirmed',
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->update([
            'username' => trim($request->username),
            'password' => Hash::make($request->password),
        ]);

        return redirect('/admin/dashboard')
            ->with('status', 'Username dan password berhasil disimpan. Anda kini bisa login lewat Google SSO maupun Username & Password.');
    }

    // --- MOBILE: GOOGLE SSO (ROLE PETUGAS / id_jabatan = 2) ---
    public function mobileGoogleLogin(Request $request)
    {
        $request->validate([
            'id_token' => 'nullable|string',
            'access_token' => 'nullable|string',
        ]);

        $googleData = null;

        if ($request->filled('id_token')) {
            $res = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $request->id_token,
            ]);
            if ($res->successful()) {
                $googleData = $res->json();
            }
        } elseif ($request->filled('access_token')) {
            $res = Http::withToken($request->access_token)
                ->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if ($res->successful()) {
                $info = $res->json();
                $googleData = [
                    'sub' => $info['sub'] ?? null,
                    'email' => $info['email'] ?? null,
                    'name' => $info['name'] ?? null,
                    'picture' => $info['picture'] ?? null,
                ];
            }
        }

        if (!$googleData || empty($googleData['email'])) {
            return response()->json([
                'status' => false,
                'message' => 'Token Google tidak valid atau kedaluwarsa.',
            ], 401);
        }

        $cleanEmail = strtolower(trim($googleData['email']));
        $petugasRoleId = $this->resolveRoleId('petugas', 2);
        $existingUser = User::where('email', $cleanEmail)->first();

        if (!$existingUser || (int) $existingUser->id_jabatan !== $petugasRoleId) {
            return response()->json([
                'status' => false,
                'message' => 'Akun Petugas harus dibuat oleh Admin sebelum login.',
            ], 403);
        }

        if (!$existingUser->is_active) {
            return response()->json([
                'status' => false,
                'message' => 'Akun Petugas dinonaktifkan. Hubungi Admin untuk bantuan.',
            ], 403);
        }

        $existingUser->update([
            'google_id' => $googleData['sub'] ?? $existingUser->google_id,
            'avatar' => $googleData['picture'] ?? $existingUser->avatar,
        ]);
        $user = $existingUser;

        $user->tokens()->delete();
        $apiToken = $user->createToken('rodas-mobile-petugas')->plainTextToken;
        $needsCredentials = empty($user->username) || empty($user->password);

        return response()->json([
            'status' => true,
            'message' => 'Login Google SSO Petugas berhasil.',
            'role' => 'petugas',
            'needs_credentials' => $needsCredentials,
            'token' => $apiToken,
            'user' => $user->load('role'),
        ]);
    }

    public function mobileSetCredentials(Request $request)
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'username' => 'required|string|min:3|max:50|unique:users,username,' . $user->id,
            'password' => 'required|string|min:6',
        ]);

        $user->update([
            'username' => trim($request->username),
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Username dan password berhasil disimpan.',
            'needs_credentials' => false,
            'user' => $user->fresh()->load('role'),
        ]);
    }
}