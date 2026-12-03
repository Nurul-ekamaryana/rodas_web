<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PetugasController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = User::query()
            ->with('role')
            ->whereHas('role', fn ($query) => $query->whereRaw('LOWER(nama_jabatan) = ?', ['petugas']))
            ->withCount('assignedTasks')
            ->withCount([
                'assignedTasks as active_assignments_count' => fn ($query) => $query->whereIn('status', ['assigned', 'in_progress']),
            ]);

        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($query) use ($search) {
                $query->where('nama', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('notlp', 'like', "%{$search}%");
            });
        }

        if ($request->query('status') === 'active') {
            $query->where('is_active', true);
        } elseif ($request->query('status') === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->orderBy('nama')->paginate(min(max((int) $request->query('per_page', 25), 1), 100));
    }

    public function store(Request $request)
    {
        if (\array_intersect(['id_jabatan', 'role', 'role_id'], \array_keys($request->all())) !== []) {
            abort(422, 'Role akun ditetapkan sebagai Petugas oleh sistem.');
        }
        $role = $this->petugasRole();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
            'notlp' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:5000'],
        ]);
        $data['id_jabatan'] = $role->id;
        $data['is_active'] = true;
        $data['password'] = Hash::make($data['password']);

        return response()->json([
            'status' => true,
            'data' => User::create($data)->load('role'),
        ], 201);
    }

    public function show(User $petugas)
    {
        abort_unless($this->isPetugas($petugas), 404);

        $petugas->load('role')->loadCount([
            'assignedTasks',
            'damageReports',
            'fieldSurveys',
            'roadHandlings',
            'uploadedDocuments',
            'assignedTasks as active_assignments_count' => fn ($query) => $query->whereIn('status', ['assigned', 'in_progress']),
        ]);

        return response()->json(['status' => true, 'data' => $petugas]);
    }

    public function records(Request $request, User $petugas, string $section)
    {
        abort_unless($this->isPetugas($petugas), 404);
        $perPage = min(max((int) $request->query('per_page', 20), 1), 100);

        $records = match ($section) {
            'assignments' => $petugas->assignedTasks()
                ->with(['assigner:id,nama', 'roadSegment:id,road_number,road_name', 'damageReport:id,damage_type'])
                ->withCount('surveys')
                ->latest()
                ->paginate($perPage),
            'reports' => $petugas->damageReports()
                ->with(['roadSegment:id,road_number,road_name', 'verifier:id,nama'])
                ->latest()
                ->paginate($perPage),
            'surveys' => $petugas->fieldSurveys()
                ->with(['assignment:id,status', 'roadSegment:id,road_number,road_name', 'verifier:id,nama'])
                ->latest('surveyed_at')
                ->paginate($perPage),
            'documents' => $petugas->uploadedDocuments()
                ->with(['uploader:id,nama', 'handling:id,road_segment_id,handling_type,status', 'handling.roadSegment:id,road_number,road_name'])
                ->latest()
                ->paginate($perPage),
            default => abort(404),
        };

        return response()->json(['status' => true, 'data' => $records]);
    }

    public function update(Request $request, User $petugas)
    {
        abort_unless($this->isPetugas($petugas), 404);
        if (\array_intersect(
            ['password', 'password_confirmation', 'id_jabatan', 'role', 'role_id'],
            \array_keys($request->all()),
        ) !== []) {
            abort(422, 'Password dan role dikelola melalui tindakan terpisah.');
        }
        $data = $request->validate([
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => ['sometimes', 'required', 'string', 'min:3', 'max:50', Rule::unique('users', 'username')->ignore($petugas->id)],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($petugas->id)],
            'notlp' => ['sometimes', 'nullable', 'string', 'max:20'],
            'alamat' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ]);

        DB::transaction(function () use ($petugas, $data) {
            $petugas->update($data);
            if (\array_key_exists('is_active', $data) && !$data['is_active']) {
                $petugas->tokens()->delete();
            }
        });

        return response()->json(['status' => true, 'data' => $petugas->fresh()->load('role')]);
    }

    public function updatePassword(Request $request, User $petugas)
    {
        abort_unless($this->isPetugas($petugas), 404);
        $data = $request->validate([
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ]);

        $petugas->update(['password' => Hash::make($data['password'])]);
        $petugas->tokens()->delete();

        return response()->json(['status' => true, 'message' => 'Password Petugas berhasil diperbarui.']);
    }

    public function destroy(User $petugas)
    {
        abort_unless($this->isPetugas($petugas), 404);
        $hasHistory = DB::table('damage_reports')->where('user_id', $petugas->id)->exists()
            || DB::table('assignments')->where('petugas_id', $petugas->id)->orWhere('assigned_by', $petugas->id)->exists()
            || DB::table('field_surveys')->where('user_id', $petugas->id)->orWhere('verified_by', $petugas->id)->exists()
            || DB::table('road_handlings')->where('assigned_to', $petugas->id)->orWhere('created_by', $petugas->id)->exists()
            || DB::table('handling_documents')->where('uploaded_by', $petugas->id)->exists();
        if ($hasHistory) {
            return response()->json([
                'status' => false,
                'message' => 'Petugas memiliki riwayat operasional dan tidak dapat dihapus.',
            ], 409);
        }

        $petugas->delete();

        return response()->json(['status' => true, 'message' => 'Petugas dihapus.']);
    }

    private function petugasRole(): Role
    {
        return Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->firstOrFail();
    }

    private function isPetugas(User $user): bool
    {
        return strtolower((string) $user->role?->nama_jabatan) === 'petugas';
    }
}
