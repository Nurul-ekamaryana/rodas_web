<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class PetugasMonitoringController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:assigned,in_progress,completed,cancelled'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $petugasRoleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
        abort_unless($petugasRoleId, 404, 'Role Petugas belum tersedia.');

        $petugas = User::query()->where('id_jabatan', $petugasRoleId);
        $activeAssignments = Assignment::query()->whereIn('status', ['assigned', 'in_progress']);
        $stats = [
            'total_petugas' => (clone $petugas)->count(),
            'active_petugas' => (clone $petugas)->where('is_active', true)->count(),
            'petugas_with_assignments' => (clone $petugas)->whereHas('assignedTasks', fn ($query) => $query->whereIn('status', ['assigned', 'in_progress']))->count(),
            'tasks_not_started' => (clone $activeAssignments)->where('status', 'assigned')->count(),
            'tasks_in_progress' => (clone $activeAssignments)->where('status', 'in_progress')->count(),
            'tasks_completed' => Assignment::query()->where('status', 'completed')->count(),
        ];

        $assignments = Assignment::query()
            ->with([
                'petugas:id,nama,username,is_active',
                'roadSegment:id,road_number,road_name',
                'damageReport:id,damage_type,latitude,longitude',
                'surveys' => fn ($query) => $query->orderByDesc('surveyed_at')->limit(1),
            ])
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('search'), function ($query, $search) {
                $query->whereHas('petugas', function ($petugasQuery) use ($search) {
                    $petugasQuery->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->latest('updated_at')
            ->paginate(min(max((int) $request->query('per_page', 25), 1), 100));

        return response()->json([
            'status' => true,
            'stats' => $stats,
            'data' => $assignments,
        ]);
    }
}
