<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\DamageReport;
use App\Models\FieldSurvey;
use App\Models\RoadHandling;
use App\Models\RoadSegment;

class LandingPageController extends Controller
{
    public function __invoke()
    {
        $roadCount = RoadSegment::query()->count();
        $assessedRoadCount = FieldSurvey::query()
            ->where('verification_status', 'verified')
            ->whereNotNull('road_segment_id')
            ->distinct()
            ->count('road_segment_id');
        $reportCounts = DamageReport::query()
            ->select('verification_status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('verification_status')
            ->pluck('aggregate', 'verification_status');

        return view('welcome', [
            'summary' => [
                'road_count' => $roadCount,
                'road_length_km' => (float) RoadSegment::query()->sum('length_km'),
                'assessed_road_count' => $assessedRoadCount,
                'unassessed_road_count' => max(0, $roadCount - $assessedRoadCount),
                'report_count' => (int) $reportCounts->sum(),
                'pending_report_count' => (int) ($reportCounts['pending'] ?? 0),
                'verified_report_count' => (int) ($reportCounts['verified'] ?? 0),
                'rejected_report_count' => (int) ($reportCounts['rejected'] ?? 0),
                'active_assignment_count' => Assignment::query()
                    ->whereIn('status', ['assigned', 'in_progress'])
                    ->count(),
                'active_handling_count' => RoadHandling::query()
                    ->where('status', 'in_progress')
                    ->count(),
            ],
        ]);
    }
}
