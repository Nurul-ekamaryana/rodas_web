<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PetugasActivityController extends Controller
{
    public function index(Request $request, User $petugas)
    {
        abort_unless(strtolower((string) $petugas->role?->nama_jabatan) === 'petugas', 404);

        $entries = [
            DB::table('assignments')->where('petugas_id', $petugas->id)
                ->selectRaw("created_at as occurred_at, 'assignment' as activity_type, 'Penugasan dibuat' as title, instruction as details, id as reference_id, status, NULL as latitude, NULL as longitude"),
            DB::table('assignments')->where('petugas_id', $petugas->id)->whereNotNull('started_at')
                ->selectRaw("started_at as occurred_at, 'assignment' as activity_type, 'Tugas dimulai' as title, instruction as details, id as reference_id, status, NULL as latitude, NULL as longitude"),
            DB::table('assignments')->where('petugas_id', $petugas->id)->whereNotNull('completed_at')
                ->selectRaw("completed_at as occurred_at, 'assignment' as activity_type, 'Tugas diselesaikan' as title, instruction as details, id as reference_id, status, NULL as latitude, NULL as longitude"),
            DB::table('assignments')->where('petugas_id', $petugas->id)->where('status', 'cancelled')
                ->selectRaw("updated_at as occurred_at, 'assignment' as activity_type, 'Penugasan dibatalkan' as title, instruction as details, id as reference_id, status, NULL as latitude, NULL as longitude"),
            DB::table('damage_reports')->where('user_id', $petugas->id)
                ->selectRaw("created_at as occurred_at, 'damage_report' as activity_type, 'Laporan kerusakan dikirim' as title, damage_type as details, id as reference_id, verification_status as status, latitude, longitude"),
            DB::table('damage_reports')->where('user_id', $petugas->id)->whereNotNull('verified_at')
                ->selectRaw("verified_at as occurred_at, 'damage_report' as activity_type, 'Laporan kerusakan diverifikasi' as title, verification_note as details, id as reference_id, verification_status as status, latitude, longitude"),
            DB::table('field_surveys')->where('user_id', $petugas->id)
                ->selectRaw("surveyed_at as occurred_at, 'field_survey' as activity_type, 'Hasil survei dikirim' as title, `condition` as details, id as reference_id, verification_status as status, latitude, longitude"),
            DB::table('field_surveys')->where('user_id', $petugas->id)->whereNotNull('verified_at')
                ->selectRaw("verified_at as occurred_at, 'field_survey' as activity_type, 'Hasil survei diverifikasi' as title, verification_note as details, id as reference_id, verification_status as status, latitude, longitude"),
            DB::table('handling_documents')->where('uploaded_by', $petugas->id)
                ->selectRaw("created_at as occurred_at, 'handling_document' as activity_type, 'Dokumentasi diunggah' as title, caption as details, id as reference_id, category as status, NULL as latitude, NULL as longitude"),
            DB::table('road_handlings')->where('assigned_to', $petugas->id)
                ->selectRaw("created_at as occurred_at, 'road_handling' as activity_type, 'Penanganan jalan ditugaskan' as title, handling_type as details, id as reference_id, status, NULL as latitude, NULL as longitude"),
        ];

        $timeline = array_shift($entries);
        foreach ($entries as $entry) {
            $timeline->unionAll($entry);
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $activities = DB::query()
            ->fromSub($timeline, 'petugas_activity')
            ->orderByDesc('occurred_at')
            ->paginate($perPage);

        return response()->json(['status' => true, 'data' => $activities]);
    }
}
