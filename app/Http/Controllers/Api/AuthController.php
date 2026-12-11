<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'portal' => 'nullable|in:web,mobile',
        ]);

        $identifier = trim($request->username);
        $user = User::with('role')
            ->where('username', $identifier)
            ->first();
        if (!$user) {
            $user = User::with('role')
                ->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
                ->first();
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Username atau password salah',
            ], 401);
        }

        $jabatan = strtolower((string) $user->role?->nama_jabatan);

        if ($jabatan === 'petugas' && !$user->is_active) {
            return response()->json([
                'status' => false,
                'message' => 'Akun Petugas dinonaktifkan. Hubungi Admin untuk bantuan.',
            ], 403);
        }

        // Validasi portal jika dikirim (web khusus admin, mobile khusus petugas)
        if ($request->portal === 'web' && $jabatan !== 'admin') {
            return response()->json([
                'status' => false,
                'message' => 'Login web RODAS khusus untuk akun Admin',
            ], 403);
        }

        if ($request->portal === 'mobile' && $jabatan !== 'petugas') {
            return response()->json([
                'status' => false,
                'message' => 'Login aplikasi mobile RODAS khusus untuk akun Petugas',
            ], 403);
        }

        $token = $user->createToken('rodas_token')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'nama' => $user->nama,
                'email' => $user->email,
                'username' => $user->username,
                'notlp' => $user->notlp,
                'alamat' => $user->alamat,
                'jabatan' => $jabatan,
            ],
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout berhasil',
        ], 200);
    }
}