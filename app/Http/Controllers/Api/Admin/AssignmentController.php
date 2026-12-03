<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:assigned,in_progress,completed,cancelled'],
        ]);
        return Assignment::query()
            ->with(['petugas:id,nama,username', 'assigner:id,nama', 'roadSegment:id,road_number,road_name', 'damageReport:id,damage_type,status'])
            ->withCount('surveys')
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(25);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'petugas_id' => ['required', 'exists:users,id'],
            'damage_report_id' => ['nullable', 'exists:damage_reports,id', 'required_without:road_segment_id'],
            'road_segment_id' => ['nullable', 'exists:road_segments,id', 'required_without:damage_report_id'],
            'instruction' => ['required', 'string', 'max:10000'],
            'due_at' => ['nullable', 'date'],
        ]);
        $roleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
        abort_unless($roleId && User::whereKey($data['petugas_id'])->where('id_jabatan', $roleId)->where('is_active', true)->exists(), 422, 'Penugasan hanya dapat diberikan kepada Petugas aktif.');
        $data['assigned_by'] = $request->user()->id;
        $data['status'] = 'assigned';

        return response()->json([
            'status' => true,
            'data' => Assignment::create($data)->load('petugas:id,nama,username', 'roadSegment'),
        ], 201);
    }

    public function show(Assignment $assignment)
    {
        return response()->json([
            'status' => true,
            'data' => $assignment->load(['petugas:id,nama,username', 'assigner:id,nama', 'roadSegment', 'damageReport', 'surveys']),
        ]);
    }

    public function update(Request $request, Assignment $assignment)
    {
        $data = $request->validate([
            'petugas_id' => ['sometimes', 'required', 'exists:users,id'],
            'damage_report_id' => ['sometimes', 'nullable', 'exists:damage_reports,id'],
            'road_segment_id' => ['sometimes', 'nullable', 'exists:road_segments,id'],
            'instruction' => ['sometimes', 'required', 'string', 'max:10000'],
            'status' => ['sometimes', 'required', 'in:cancelled'],
            'due_at' => ['sometimes', 'nullable', 'date'],
        ]);
        abort_if(\in_array($assignment->status, ['completed', 'cancelled'], true), 409, 'Penugasan yang sudah selesai atau dibatalkan tidak dapat diubah.');
        if (\array_key_exists('status', $data)) {
            abort_if(\count($data) !== 1, 422, 'Pembatalan penugasan harus menjadi tindakan tersendiri.');
            return $this->cancel($assignment);
        }

        $reportId = \array_key_exists('damage_report_id', $data) ? $data['damage_report_id'] : $assignment->damage_report_id;
        $roadId = \array_key_exists('road_segment_id', $data) ? $data['road_segment_id'] : $assignment->road_segment_id;
        abort_if(!$reportId && !$roadId, 422, 'Penugasan harus terhubung ke laporan atau ruas jalan.');
        if (isset($data['petugas_id'])) {
            $roleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
            abort_if($assignment->status !== 'assigned' || $assignment->started_at, 409, 'Petugas hanya dapat diganti sebelum tugas dimulai.');
            abort_unless($roleId && User::whereKey($data['petugas_id'])->where('id_jabatan', $roleId)->where('is_active', true)->exists(), 422, 'Penugasan hanya dapat diberikan kepada Petugas aktif.');
        }
        if ($assignment->started_at && (\array_key_exists('damage_report_id', $data) || \array_key_exists('road_segment_id', $data))) {
            abort(409, 'Laporan atau ruas jalan tidak dapat diubah setelah tugas dimulai.');
        }
        $assignment->update($data);

        return response()->json(['status' => true, 'data' => $assignment->fresh()->load('petugas:id,nama,username', 'roadSegment')]);
    }

    public function cancel(Assignment $assignment)
    {
        if ($assignment->status === 'completed') {
            return response()->json([
                'status' => false,
                'message' => 'Penugasan yang telah selesai tidak dapat dibatalkan.',
            ], 409);
        }

        if ($assignment->status !== 'cancelled') {
            $assignment->update(['status' => 'cancelled']);
        }

        return response()->json(['status' => true, 'data' => $assignment->fresh()]);
    }

    public function destroy(Assignment $assignment)
    {
        if ($assignment->status !== 'assigned' || $assignment->started_at || $assignment->surveys()->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Penugasan yang telah dimulai atau memiliki hasil survei harus dibatalkan, bukan dihapus.',
            ], 409);
        }

        $assignment->delete();

        return response()->json(['status' => true, 'message' => 'Penugasan yang belum dimulai dihapus.']);
    }
}
