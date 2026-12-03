<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DamageReportController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'damage_type' => ['required', 'string', 'max:255'],
            'severity' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:10000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $petugasRoleId = Role::query()->whereRaw('LOWER(nama_jabatan) = ?', ['petugas'])->value('id');
        abort_unless($petugasRoleId && User::whereKey($data['user_id'])->where('id_jabatan', $petugasRoleId)->where('is_active', true)->exists(), 422, 'Pelapor harus merupakan akun Petugas aktif.');
        $data['status'] = 'open';
        $data['verification_status'] = 'pending';

        return response()->json([
            'status' => true,
            'data' => DamageReport::create($data)->load('reporter:id,nama'),
        ], 201);
    }

    public function show(DamageReport $damageReport)
    {
        return response()->json([
            'status' => true,
            'data' => $damageReport->load(['reporter:id,nama', 'verifier:id,nama', 'roadSegment']),
        ]);
    }

    public function update(Request $request, DamageReport $damageReport)
    {
        abort_if(
            array_intersect(['damage_type', 'severity', 'description', 'latitude', 'longitude'], array_keys($request->all())),
            409,
            'Isi laporan Petugas tidak dapat diubah tanpa mekanisme koreksi dan riwayat perubahan.',
        );
        $data = $request->validate([
            'status' => ['sometimes', 'required', 'in:open,resolved'],
        ]);
        $damageReport->update($data);

        return response()->json(['status' => true, 'data' => $damageReport->fresh()->load('reporter:id,nama')]);
    }

    public function verify(Request $request, DamageReport $damageReport)
    {
        abort_unless($damageReport->verification_status === 'pending', 409, 'Laporan ini sudah memiliki keputusan verifikasi.');
        $data = $request->validate([
            'verification_status' => ['required', 'in:verified,rejected'],
            'verification_note' => ['nullable', 'string', 'max:5000', 'required_if:verification_status,rejected'],
        ]);
        $damageReport->update([
            'verification_status' => $data['verification_status'],
            'verification_note' => $data['verification_note'] ?? null,
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);

        return response()->json(['status' => true, 'data' => $damageReport->fresh()->load('verifier:id,nama')]);
    }

    public function photo(DamageReport $damageReport)
    {
        abort_unless($damageReport->image_path, 404, 'Foto laporan tidak tersedia.');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($damageReport->image_path), 404, 'File foto tidak ditemukan.');
        $mimeType = $disk->mimeType($damageReport->image_path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true), 415, 'Format foto tidak didukung.');

        return response()->file($disk->path($damageReport->image_path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(DamageReport $damageReport)
    {
        abort_unless($damageReport->verification_status === 'pending', 409, 'Laporan yang sudah diputuskan tidak dapat dihapus.');
        $hasHistory = DB::table('assignments')->where('damage_report_id', $damageReport->id)->exists()
            || DB::table('field_surveys')->where('damage_report_id', $damageReport->id)->exists()
            || DB::table('road_handlings')->where('damage_report_id', $damageReport->id)->exists();
        if ($hasHistory) {
            return response()->json([
                'status' => false,
                'message' => 'Laporan memiliki penugasan, survei, atau penanganan terkait dan tidak dapat dihapus.',
            ], 409);
        }

        $damageReport->delete();

        return response()->json(['status' => true, 'message' => 'Laporan dihapus.']);
    }
}
