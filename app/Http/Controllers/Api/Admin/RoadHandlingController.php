<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\Role;
use App\Models\RoadHandling;
use App\Models\User;
use Illuminate\Http\Request;

class RoadHandlingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:planned,in_progress,completed,cancelled'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return RoadHandling::query()
            ->with(['roadSegment:id,road_number,road_name', 'damageReport:id,damage_type,status', 'assignee:id,nama,username', 'creator:id,nama'])
            ->withCount('documents')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate($filters['per_page'] ?? 25);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'road_segment_id' => ['required', 'exists:road_segments,id'],
            'damage_report_id' => ['nullable', 'exists:damage_reports,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'handling_type' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:10000'],
            'target_completion_on' => ['nullable', 'date'],
        ]);
        if (!empty($data['damage_report_id'])) {
            abort_unless(DamageReport::whereKey($data['damage_report_id'])->where('verification_status', 'verified')->exists(), 422, 'Penanganan hanya dapat ditautkan ke laporan terverifikasi.');
        }
        if (!empty($data['assigned_to'])) {
            $roleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
            abort_unless($roleId && User::whereKey($data['assigned_to'])->where('id_jabatan', $roleId)->exists(), 422, 'Penanganan hanya dapat ditugaskan kepada Petugas.');
        }
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'planned';

        return response()->json([
            'status' => true,
            'data' => RoadHandling::create($data)->load(['roadSegment', 'assignee:id,nama,username']),
        ], 201);
    }

    public function show(RoadHandling $roadHandling)
    {
        return response()->json([
            'status' => true,
            'data' => $roadHandling->load(['roadSegment', 'damageReport', 'assignee:id,nama,username', 'creator:id,nama', 'documents.uploader:id,nama']),
        ]);
    }

    public function update(Request $request, RoadHandling $roadHandling)
    {
        $data = $request->validate([
            'road_segment_id' => ['sometimes', 'required', 'exists:road_segments,id'],
            'damage_report_id' => ['sometimes', 'nullable', 'exists:damage_reports,id'],
            'assigned_to' => ['sometimes', 'nullable', 'exists:users,id'],
            'handling_type' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['sometimes', 'required', 'string', 'max:10000'],
            'status' => ['sometimes', 'required', 'in:planned,in_progress,completed,cancelled'],
            'progress_percent' => ['sometimes', 'required', 'integer', 'min:0', 'max:100'],
            'started_on' => ['sometimes', 'nullable', 'date'],
            'target_completion_on' => ['sometimes', 'nullable', 'date'],
        ]);
        if (array_key_exists('damage_report_id', $data) && $data['damage_report_id'] !== null) {
            abort_unless(DamageReport::whereKey($data['damage_report_id'])->where('verification_status', 'verified')->exists(), 422, 'Penanganan hanya dapat ditautkan ke laporan terverifikasi.');
        }
        if (array_key_exists('assigned_to', $data) && $data['assigned_to'] !== null) {
            $roleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
            abort_unless($roleId && User::whereKey($data['assigned_to'])->where('id_jabatan', $roleId)->exists(), 422, 'Penanganan hanya dapat ditugaskan kepada Petugas.');
        }
        if (($data['status'] ?? null) === 'completed') {
            if ((int) ($data['progress_percent'] ?? $roadHandling->progress_percent) !== 100) {
                abort(422, 'Progres harus mencapai 100 persen sebelum pekerjaan ditandai selesai.');
            }
            $data['completed_at'] = $roadHandling->completed_at ?? now();
        } elseif (isset($data['status']) && $data['status'] !== 'completed') {
            $data['completed_at'] = null;
        }
        if (isset($data['progress_percent']) && (int) $data['progress_percent'] === 100 && ($data['status'] ?? $roadHandling->status) !== 'completed') {
            abort(422, 'Pekerjaan dengan progres 100 persen harus berstatus selesai.');
        }
        if (($data['status'] ?? null) === 'in_progress' && empty($data['started_on'])) {
            $data['started_on'] = $roadHandling->started_on ?? now()->toDateString();
        }
        $roadHandling->update($data);

        return response()->json([
            'status' => true,
            'data' => $roadHandling->fresh()->load(['roadSegment', 'assignee:id,nama,username'])->loadCount('documents'),
        ]);
    }

    public function destroy(RoadHandling $roadHandling)
    {
        if ($roadHandling->documents()->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Hapus dokumentasi terlebih dahulu sebelum menghapus penanganan.',
            ], 409);
        }
        $roadHandling->delete();

        return response()->json(['status' => true, 'message' => 'Penanganan dihapus.']);
    }
}
