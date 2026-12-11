<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\FieldSurvey;
use App\Models\RoadSegment;

class GisController extends Controller
{
    public function stats()
    {
        return response()->json([
            'status' => true,
            'data' => [
                'assignments' => [
                    'active' => Assignment::whereIn('status', ['assigned', 'in_progress'])->count(),
                    'completed' => Assignment::where('status', 'completed')->count(),
                ],
                'reports' => [
                    'total' => FieldSurvey::count(),
                ],
            ],
        ]);
    }

    public function roads()
    {
        $roads = RoadSegment::query()
            ->with('latestSurvey')
            ->withCount('fieldSurveys')
            ->get();

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $roads->map(fn (RoadSegment $road): array => [
                'type' => 'Feature',
                'id' => $road->road_number,
                'geometry' => $road->geometry,
                'properties' => [
                    'road_segment_id' => $road->id,
                    'NO_RUAS_1' => $road->road_number,
                    'NM_RUAS_1' => $road->road_name,
                    'Status_1' => $road->road_status,
                    'Panjang_KM' => (string) $road->length_km,
                    'condition' => $road->latestSurvey?->condition,
                    'last_surveyed_at' => $road->latestSurvey?->surveyed_at?->toIso8601String(),
                    'survey_count' => $road->field_surveys_count,
                ],
            ]),
        ]);
    }
}
