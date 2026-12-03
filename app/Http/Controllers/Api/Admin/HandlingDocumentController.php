<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HandlingDocument;
use App\Models\RoadHandling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HandlingDocumentController extends Controller
{
    public function store(Request $request, RoadHandling $roadHandling)
    {
        return $this->storeDocument($request, $roadHandling);
    }

    public function storeForPetugas(Request $request, RoadHandling $roadHandling)
    {
        abort_unless((int) $roadHandling->assigned_to === (int) $request->user()->id, 404);
        abort_if(\in_array($roadHandling->status, ['completed', 'cancelled'], true), 409, 'Dokumentasi hanya dapat dikirim untuk pekerjaan yang belum selesai.');

        return $this->storeDocument($request, $roadHandling);
    }

    private function storeDocument(Request $request, RoadHandling $roadHandling)
    {
        $data = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'category' => ['required', 'in:before,progress,result'],
            'caption' => ['nullable', 'string', 'max:5000'],
        ]);
        $file = $data['file'];
        $path = $file->store('handling-documents', 'local');
        if (!$path) {
            return response()->json(['status' => false, 'message' => 'Dokumentasi gagal disimpan.'], 500);
        }

        $document = $roadHandling->documents()->create([
            'uploaded_by' => $request->user()->id,
            'file_path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'category' => $data['category'],
            'caption' => $data['caption'] ?? null,
        ])->load('uploader:id,nama');

        return response()->json(['status' => true, 'data' => $document], 201);
    }

    public function show(HandlingDocument $handlingDocument)
    {
        return $this->fileResponse($handlingDocument);
    }

    public function showForPetugas(Request $request, RoadHandling $roadHandling, HandlingDocument $handlingDocument)
    {
        abort_unless((int) $roadHandling->assigned_to === (int) $request->user()->id, 404);
        abort_unless((int) $handlingDocument->road_handling_id === (int) $roadHandling->id, 404);

        return $this->fileResponse($handlingDocument);
    }

    private function fileResponse(HandlingDocument $handlingDocument)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($handlingDocument->file_path), 404, 'Dokumentasi tidak ditemukan.');
        abort_unless(\in_array($handlingDocument->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 415, 'Format dokumentasi tidak didukung.');

        return response()->file($disk->path($handlingDocument->file_path), [
            'Content-Type' => $handlingDocument->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(HandlingDocument $handlingDocument)
    {
        $path = $handlingDocument->file_path;
        $fileExists = Storage::disk('local')->exists($path);
        $handlingDocument->delete();
        if ($fileExists && !Storage::disk('local')->delete($path)) {
            return response()->json([
                'status' => false,
                'message' => 'Metadata dokumentasi dihapus, tetapi file gagal dihapus dari penyimpanan.',
            ], 500);
        }

        return response()->json(['status' => true, 'message' => 'Dokumentasi dihapus.']);
    }
}
