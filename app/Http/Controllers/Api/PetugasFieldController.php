<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\DamageReport;
use App\Models\FieldSurvey;
use Illuminate\Http\Request;

class PetugasFieldController extends Controller
{
    private const CONDITIONS = ['baik', 'sedang', 'rusak_ringan', 'rusak_berat'];

    public function assignments(Request $request)
    {
        return Assignment::query()
            ->where('petugas_id', $request->user()->id)
            ->with(['roadSegment:id,road_number,road_name', 'damageReport:id,damage_type,status'])
            ->withCount('surveys')
            ->latest()
            ->paginate(25);
    }

    public function showAssignment(Request $request, Assignment $assignment)
    {
        $this->ensureOwner($request, $assignment);

        return response()->json([
            'status' => true,
            'data' => $assignment->load(['roadSegment', 'damageReport', 'surveys']),
        ]);
    }

    public function start(Request $request, Assignment $assignment)
    {
        $this->ensureOwner($request, $assignment);
        abort_unless($assignment->status === 'assigned', 409, 'Penugasan tidak berstatus ditugaskan.');
        $assignment->update([
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return response()->json(['status' => true, 'data' => $assignment->fresh()]);
    }

    public function storeSurvey(Request $request, Assignment $assignment)
    {
        $this->ensureOwner($request, $assignment);
        abort_unless($assignment->status === 'in_progress', 409, 'Mulai penugasan sebelum mengirim survei.');
        $data = $request->validate([
            'condition' => ['required', 'in:'.implode(',', self::CONDITIONS)],
            'damage_type' => ['nullable', 'string', 'max:255'],
            'severity' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $imagePath = $data['image']->store('field-surveys', 'local');
        if (!$imagePath) {
            return response()->json(['status' => false, 'message' => 'Foto survei gagal disimpan.'], 500);
        }

        $survey = FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $request->user()->id,
            'damage_report_id' => $assignment->damage_report_id,
            'road_segment_id' => $assignment->road_segment_id,
            'condition' => $data['condition'],
            'damage_type' => $data['damage_type'] ?? null,
            'severity' => $data['severity'] ?? null,
            'description' => $data['description'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'image_path' => $imagePath,
            'status' => 'submitted',
            'verification_status' => 'pending',
            'surveyed_at' => now(),
        ]);

        return response()->json(['status' => true, 'data' => $survey], 201);
    }

    public function complete(Request $request, Assignment $assignment)
    {
        $this->ensureOwner($request, $assignment);
        abort_unless($assignment->status === 'in_progress', 409, 'Hanya penugasan berjalan yang dapat diselesaikan.');
        abort_unless($assignment->surveys()->exists(), 422, 'Kirim setidaknya satu hasil survei sebelum menyelesaikan penugasan.');
        $assignment->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json(['status' => true, 'data' => $assignment->fresh()]);
    }

    public function reports(Request $request)
    {
        return DamageReport::query()
            ->where('user_id', $request->user()->id)
            ->with(['roadSegment:id,road_number,road_name'])
            ->latest()
            ->paginate(25);
    }

    public function storeReport(Request $request)
    {
        $data = $request->validate([
            'damage_type' => ['required', 'string', 'max:255'],
            'severity' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        $imagePath = $data['image']->store('damage-reports', 'local');
        if (!$imagePath) {
            return response()->json(['status' => false, 'message' => 'Foto laporan gagal disimpan.'], 500);
        }

        $report = DamageReport::create([
            'user_id' => $request->user()->id,
            'damage_type' => $data['damage_type'],
            'severity' => $data['severity'] ?? null,
            'description' => $data['description'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'image_path' => $imagePath,
            'status' => 'open',
            'verification_status' => 'pending',
        ]);

        return response()->json(['status' => true, 'data' => $report], 201);
    }

    private function ensureOwner(Request $request, Assignment $assignment): void
    {
        abort_unless((int) $assignment->petugas_id === (int) $request->user()->id, 404);
    }
}
