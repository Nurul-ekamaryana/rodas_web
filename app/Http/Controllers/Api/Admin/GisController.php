<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\DamageReport;
use App\Models\FieldSurvey;
use App\Models\RoadHandling;
use App\Models\RoadSegment;
use App\Services\RoadMatcher;
use Illuminate\Http\Request;

class GisController extends Controller
{
    private const CONDITIONS = ['baik', 'sedang', 'rusak_ringan', 'rusak_berat'];

    public function stats()
    {
        $conditionCounts = array_fill_keys(self::CONDITIONS, 0);
        $assessedRoadIds = [];
        $latestSurveys = FieldSurvey::query()
            ->where('verification_status', 'verified')
            ->whereNotNull('road_segment_id')
            ->orderByDesc('surveyed_at')
            ->orderByDesc('id')
            ->get(['road_segment_id', 'condition']);

        foreach ($latestSurveys as $survey) {
            $roadId = (int) $survey->road_segment_id;
            if (isset($assessedRoadIds[$roadId])) {
                continue;
            }

            $assessedRoadIds[$roadId] = true;
            if (isset($conditionCounts[$survey->condition])) {
                $conditionCounts[$survey->condition]++;
            }
        }

        $reportCounts = DamageReport::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $reportVerificationCounts = DamageReport::query()
            ->selectRaw('verification_status, COUNT(*) as aggregate')
            ->groupBy('verification_status')
            ->pluck('aggregate', 'verification_status');
        $handlingCounts = RoadHandling::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $reportTypes = DamageReport::query()
            ->selectRaw('damage_type, COUNT(*) as aggregate')
            ->groupBy('damage_type')
            ->orderByDesc('aggregate')
            ->limit(8)
            ->get()
            ->map(fn ($row) => ['label' => $row->damage_type, 'value' => (int) $row->aggregate]);
        $reportTimeline = DamageReport::query()
            ->selectRaw('DATE(created_at) as report_date, COUNT(*) as aggregate')
            ->where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->groupBy('report_date')
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => ['label' => $row->report_date, 'value' => (int) $row->aggregate]);
        $handlingAverageProgress = RoadHandling::query()->avg('progress_percent');

        return response()->json([
            'status' => true,
            'data' => [
                'roads' => [
                    'count' => RoadSegment::count(),
                    'length_km' => (float) RoadSegment::sum('length_km'),
                    'unassessed' => max(0, RoadSegment::count() - count($assessedRoadIds)),
                    'conditions' => $conditionCounts,
                ],
                'reports' => [
                    'total' => (int) $reportCounts->sum(),
                    'by_status' => $reportCounts,
                    'by_verification_status' => $reportVerificationCounts,
                    'pending_verification' => (int) ($reportVerificationCounts['pending'] ?? 0),
                    'by_damage_type' => $reportTypes,
                    'timeline_30_days' => $reportTimeline,
                ],
                'assignments' => [
                    'active' => Assignment::whereIn('status', ['assigned', 'in_progress'])->count(),
                    'completed' => Assignment::where('status', 'completed')->count(),
                ],
                'handlings' => [
                    'in_progress' => (int) ($handlingCounts['in_progress'] ?? 0),
                    'completed' => (int) ($handlingCounts['completed'] ?? 0),
                    'by_status' => $handlingCounts,
                    'average_progress_percent' => $handlingAverageProgress === null ? null : (float) $handlingAverageProgress,
                ],
            ],
        ]);
    }

    public function roads()
    {
        $roads = RoadSegment::query()
            ->with(['latestVerifiedSurvey'])
            ->withCount(['damageReports', 'fieldSurveys as verified_surveys_count' => fn ($query) => $query->where('verification_status', 'verified')])
            ->get();
        $reportsByRoad = DamageReport::query()
            ->whereNotNull('road_segment_id')
            ->selectRaw('road_segment_id, damage_type, COUNT(*) as aggregate')
            ->groupBy('road_segment_id', 'damage_type')
            ->get()
            ->groupBy('road_segment_id');
        $surveysByRoad = FieldSurvey::query()
            ->where('verification_status', 'verified')
            ->whereNotNull('road_segment_id')
            ->select(['road_segment_id', 'condition'])
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('road_segment_id', 'condition')
            ->get()
            ->groupBy('road_segment_id');
        $handlingsByRoad = RoadHandling::query()
            ->selectRaw('road_segment_id, status, COUNT(*) as aggregate')
            ->groupBy('road_segment_id', 'status')
            ->get()
            ->groupBy('road_segment_id');

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $roads->map(function (RoadSegment $road) use ($reportsByRoad, $surveysByRoad, $handlingsByRoad): array {
                $latestSurvey = $road->latestVerifiedSurvey;
                $reportCounts = $reportsByRoad->get($road->id, collect())
                    ->mapWithKeys(fn ($row) => [$row->damage_type => (int) $row->aggregate]);
                $surveyCounts = $surveysByRoad->get($road->id, collect())
                    ->mapWithKeys(fn ($row) => [$row->condition => (int) $row->aggregate]);
                $handlingCounts = $handlingsByRoad->get($road->id, collect())
                    ->mapWithKeys(fn ($row) => [$row->status => (int) $row->aggregate]);

                return [
                    'type' => 'Feature',
                    'id' => $road->road_number,
                    'geometry' => $road->geometry,
                    'properties' => [
                        'road_segment_id' => $road->id,
                        'NO_RUAS_1' => $road->road_number,
                        'NM_RUAS_1' => $road->road_name,
                        'Status_1' => $road->road_status,
                        'Panjang_KM' => (string) $road->length_km,
                        'condition' => $latestSurvey?->condition,
                        'last_surveyed_at' => $latestSurvey?->surveyed_at?->toIso8601String(),
                        'reports_count' => $road->damage_reports_count,
                        'report_counts_by_type' => $reportCounts,
                        'verified_surveys_count' => $road->verified_surveys_count,
                        'verified_survey_counts_by_condition' => $surveyCounts,
                        'handling_counts_by_status' => $handlingCounts,
                    ],
                ];
            }),
        ]);
    }

    public function reports(Request $request)
    {
        $filters = $request->validate([
            'verification_status' => ['nullable', 'in:pending,verified,rejected'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $reports = DamageReport::query()
            ->with(['reporter:id,nama', 'roadSegment:id,road_number,road_name'])
            ->when($filters['verification_status'] ?? null, fn ($query, $status) => $query->where('verification_status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('created_at')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json($reports);
    }

    public function roadCandidates(DamageReport $damageReport, RoadMatcher $matcher)
    {
        $candidates = $matcher->candidates(
            (float) $damageReport->latitude,
            (float) $damageReport->longitude,
        );

        return response()->json([
            'status' => true,
            'tolerance_meters' => config('rodas.road_match_tolerance_meters', 30),
            'confirmed_road_segment_id' => $damageReport->road_segment_id,
            'candidates' => $candidates,
        ]);
    }

    public function confirmRoad(Request $request, DamageReport $damageReport, RoadMatcher $matcher)
    {
        $validated = $request->validate([
            'road_segment_id' => ['required', 'exists:road_segments,id'],
        ]);
        $road = RoadSegment::findOrFail($validated['road_segment_id']);
        $distance = $matcher->distanceToRoad(
            (float) $damageReport->latitude,
            (float) $damageReport->longitude,
            $road,
        );

        $damageReport->update([
            'road_segment_id' => $road->id,
            'road_match_distance_m' => $distance,
            'road_match_confirmed_by' => $request->user()->id,
            'road_match_confirmed_at' => now(),
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Ruas laporan dikonfirmasi oleh Admin.',
            'data' => $damageReport->fresh()->load('roadSegment'),
        ]);
    }
}
