<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\FieldSurvey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FieldSurveyController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return FieldSurvey::query()
            ->with(['surveyor:id,nama,username', 'roadSegment:id,road_number,road_name', 'assignment:id,status,instruction'])
            ->latest('surveyed_at')
            ->paginate($filters['per_page'] ?? 25);
    }

    public function show(FieldSurvey $fieldSurvey)
    {
        return response()->json([
            'status' => true,
            'data' => $fieldSurvey->load(['surveyor:id,nama,username', 'roadSegment', 'assignment']),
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

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka output ekspor.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'ID Laporan',
                'Nama Surveyor',
                'Username Surveyor',
                'Nomor Ruas',
                'Nama Ruas',
                'Kondisi Jalan',
                'Jenis Kerusakan',
                'Tingkat Keparahan',
                'Deskripsi',
                'Latitude',
                'Longitude',
                'Waktu Survei',
                'ID Penugasan',
                'Status Penugasan',
                'Instruksi Penugasan',
            ], ',', '"', '');

            FieldSurvey::query()
                ->with([
                    'surveyor:id,nama,username',
                    'roadSegment:id,road_number,road_name',
                    'assignment:id,status,instruction',
                ])
                ->orderBy('id')
                ->chunk(500, function ($surveys) use ($output): void {
                    foreach ($surveys as $survey) {
                        fputcsv($output, [
                            $survey->id,
                            self::spreadsheetSafeText($survey->surveyor?->nama),
                            self::spreadsheetSafeText($survey->surveyor?->username),
                            self::spreadsheetSafeText($survey->roadSegment?->road_number),
                            self::spreadsheetSafeText($survey->roadSegment?->road_name),
                            self::spreadsheetSafeText($survey->condition),
                            self::spreadsheetSafeText($survey->damage_type),
                            self::spreadsheetSafeText($survey->severity),
                            self::spreadsheetSafeText($survey->description),
                            $survey->latitude,
                            $survey->longitude,
                            $survey->surveyed_at?->format('Y-m-d H:i:s'),
                            $survey->assignment_id,
                            self::spreadsheetSafeText($survey->assignment?->status),
                            self::spreadsheetSafeText($survey->assignment?->instruction),
                        ], ',', '"', '');
                    }
                });

            fclose($output);
        }, 'laporan-hasil-penugasan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private static function spreadsheetSafeText(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[\t\r\n ]*[=+\-@]/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
