<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\FieldSurvey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FieldSurveyController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'verification_status' => ['nullable', 'in:pending,verified,rejected'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return FieldSurvey::query()
            ->with(['surveyor:id,nama,username', 'verifier:id,nama', 'roadSegment:id,road_number,road_name', 'assignment:id,status'])
            ->when($filters['verification_status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
            ->latest('surveyed_at')
            ->paginate($filters['per_page'] ?? 25);
    }

    public function show(FieldSurvey $fieldSurvey)
    {
        return response()->json([
            'status' => true,
            'data' => $fieldSurvey->load(['surveyor:id,nama,username', 'verifier:id,nama', 'roadSegment', 'assignment']),
        ]);
    }

    public function verify(Request $request, FieldSurvey $fieldSurvey)
    {
        abort_unless($fieldSurvey->verification_status === 'pending', 409, 'Survei ini sudah memiliki keputusan verifikasi.');
        $data = $request->validate([
            'verification_status' => ['required', 'in:verified,rejected'],
            'verification_note' => ['nullable', 'string', 'max:5000', 'required_if:verification_status,rejected'],
        ]);
        $fieldSurvey->update([
            'verification_status' => $data['verification_status'],
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
            'verification_note' => $data['verification_note'] ?? null,
        ]);

        return response()->json([
            'status' => true,
            'data' => $fieldSurvey->fresh()->load(['surveyor:id,nama', 'verifier:id,nama', 'roadSegment']),
        ]);
    }

    public function photo(FieldSurvey $fieldSurvey)
    {
        abort_unless($fieldSurvey->image_path, 404, 'Foto survei tidak tersedia.');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($fieldSurvey->image_path), 404, 'File foto tidak ditemukan.');
        $mimeType = $disk->mimeType($fieldSurvey->image_path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 415, 'Format foto tidak didukung.');

        return response()->file($disk->path($fieldSurvey->image_path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
