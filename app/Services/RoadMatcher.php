<?php

namespace App\Services;

use App\Models\RoadSegment;

class RoadMatcher
{
    public function candidates(float $latitude, float $longitude, ?int $limit = 5): array
    {
        return RoadSegment::query()
            ->get(['id', 'road_number', 'road_name', 'road_status', 'geometry'])
            ->map(function (RoadSegment $road) use ($latitude, $longitude): array {
                return [
                    'road_segment_id' => $road->id,
                    'road_number' => $road->road_number,
                    'road_name' => $road->road_name,
                    'road_status' => $road->road_status,
                    'distance_meters' => round($this->distanceToLine(
                        $latitude,
                        $longitude,
                        $road->geometry['coordinates'] ?? [],
                    ), 2),
                ];
            })
            ->sortBy('distance_meters')
            ->take($limit)
            ->values()
            ->map(function (array $candidate): array {
                $candidate['within_tolerance'] = $candidate['distance_meters'] <= config('rodas.road_match_tolerance_meters', 30);

                return $candidate;
            })
            ->all();
    }

    public function distanceToRoad(float $latitude, float $longitude, RoadSegment $road): float
    {
        return $this->distanceToLine($latitude, $longitude, $road->geometry['coordinates'] ?? []);
    }

    private function distanceToLine(float $latitude, float $longitude, array $coordinates): float
    {
        if (count($coordinates) < 2) {
            return INF;
        }

        $earthRadius = 6371008.8;
        $latitudeRadians = deg2rad($latitude);
        $metersPerDegreeLatitude = $earthRadius * M_PI / 180;
        $metersPerDegreeLongitude = $metersPerDegreeLatitude * cos($latitudeRadians);
        $pointX = 0.0;
        $pointY = 0.0;
        $minimumDistanceSquared = INF;

        for ($index = 1, $count = count($coordinates); $index < $count; $index++) {
            $previous = $coordinates[$index - 1];
            $current = $coordinates[$index];
            $startX = ((float) $previous[0] - $longitude) * $metersPerDegreeLongitude;
            $startY = ((float) $previous[1] - $latitude) * $metersPerDegreeLatitude;
            $endX = ((float) $current[0] - $longitude) * $metersPerDegreeLongitude;
            $endY = ((float) $current[1] - $latitude) * $metersPerDegreeLatitude;
            $segmentX = $endX - $startX;
            $segmentY = $endY - $startY;
            $segmentLengthSquared = ($segmentX * $segmentX) + ($segmentY * $segmentY);
            $projection = $segmentLengthSquared === 0.0
                ? 0.0
                : max(0.0, min(1.0, -(($startX * $segmentX) + ($startY * $segmentY)) / $segmentLengthSquared));
            $nearestX = $startX + ($projection * $segmentX);
            $nearestY = $startY + ($projection * $segmentY);
            $distanceSquared = ($nearestX * $nearestX) + ($nearestY * $nearestY);
            $minimumDistanceSquared = min($minimumDistanceSquared, $distanceSquared);
        }

        return sqrt($minimumDistanceSquared);
    }
}
