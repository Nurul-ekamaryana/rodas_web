<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\FieldSurvey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PetugasFieldController extends Controller
{
    private const CONDITIONS = ['baik', 'sedang', 'rusak_ringan', 'rusak_berat'];

    public function assignments(Request $request)
    {
        return Assignment::query()
            ->where('petugas_id', $request->user()->id)
            ->with('roadSegment:id,road_number,road_name')
            ->withCount('surveys')
            ->latest()
            ->paginate(25);
    }

    public function showAssignment(Request $request, Assignment $assignment)
    {
        $this->ensureOwner($request, $assignment);

        return response()->json([
            'status' => true,
            'data' => $assignment->load(['roadSegment', 'surveys']),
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
            'road_segment_id' => $assignment->road_segment_id,
            'condition' => $data['condition'],
            'damage_type' => $data['damage_type'] ?? null,
            'severity' => $data['severity'] ?? null,
            'description' => $data['description'] ?? null,
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'image_path' => $imagePath,
            'status' => 'submitted',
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
        return FieldSurvey::query()
            ->where('user_id', $request->user()->id)
            ->with(['roadSegment:id,road_number,road_name', 'assignment:id,status,instruction'])
            ->latest()
            ->paginate(25);
    }

    public function destroyReport(Request $request, FieldSurvey $fieldSurvey)
    {
        abort_unless((int) $fieldSurvey->user_id === (int) $request->user()->id, 404);

        $imagePath = $fieldSurvey->image_path;
        if (!$fieldSurvey->delete()) {
            return response()->json([
                'status' => false,
                'message' => 'Laporan gagal dihapus.',
            ], 500);
        }

        if ($imagePath !== null) {
            $disk = Storage::disk('local');
            if ($disk->exists($imagePath) && !$disk->delete($imagePath)) {
                Log::error('Deleted field survey photo could not be removed.', [
                    'field_survey_id' => $fieldSurvey->id,
                ]);

                return response()->json([
                    'status' => false,
                    'message' => 'Laporan terhapus, tetapi foto gagal dihapus dari penyimpanan.',
                ], 500);
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Laporan berhasil dihapus.',
        ]);
    }

    private function ensureOwner(Request $request, Assignment $assignment): void
    {
        abort_unless((int) $assignment->petugas_id === (int) $request->user()->id, 404);
    }
}
