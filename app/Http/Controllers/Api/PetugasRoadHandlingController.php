<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RoadHandling;
use Illuminate\Http\Request;

class PetugasRoadHandlingController extends Controller
{
    public function index(Request $request)
    {
        return RoadHandling::query()
            ->where('assigned_to', $request->user()->id)
            ->with([
                'roadSegment:id,road_number,road_name',
                'damageReport:id,damage_type',
                'documents:id,road_handling_id,uploaded_by,original_name,mime_type,category,caption,created_at',
            ])
            ->latest('updated_at')
            ->paginate(25);
    }

    public function show(Request $request, RoadHandling $roadHandling)
    {
        $this->ensureOwner($request, $roadHandling);

        return response()->json([
            'status' => true,
            'data' => $roadHandling->load([
                'roadSegment',
                'damageReport',
                'documents:id,road_handling_id,uploaded_by,original_name,mime_type,category,caption,created_at',
            ]),
        ]);
    }

    private function ensureOwner(Request $request, RoadHandling $roadHandling): void
    {
        abort_unless((int) $roadHandling->assigned_to === (int) $request->user()->id, 404);
    }
}
