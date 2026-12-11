<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\FieldSurvey;
use App\Models\RoadSegment;

class LandingPageController extends Controller
{
    public function __invoke()
    {
        $roadCount = RoadSegment::query()->count();
        $assessedRoadCount = FieldSurvey::query()
            ->whereNotNull('road_segment_id')
            ->distinct()
            ->count('road_segment_id');

        return view('welcome', [
            'summary' => [
                'road_count' => $roadCount,
                'road_length_km' => (float) RoadSegment::query()->sum('length_km'),
                'assessed_road_count' => $assessedRoadCount,
                'unassessed_road_count' => max(0, $roadCount - $assessedRoadCount),
                'report_count' => FieldSurvey::query()->count(),
                'active_assignment_count' => Assignment::query()
                    ->whereIn('status', ['assigned', 'in_progress'])
                    ->count(),
                'completed_assignment_count' => Assignment::query()
                    ->where('status', 'completed')
                    ->count(),
            ],
        ]);
    }
}
