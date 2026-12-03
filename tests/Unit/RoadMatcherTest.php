<?php

namespace Tests\Unit;

use App\Models\RoadSegment;
use App\Services\RoadMatcher;
use PHPUnit\Framework\TestCase;

class RoadMatcherTest extends TestCase
{
    public function test_it_measures_distance_from_a_gps_point_to_the_nearest_line_segment(): void
    {
        $road = new RoadSegment([
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => [
                    [107.7000, -6.5000],
                    [107.7100, -6.5000],
                ],
            ],
        ]);
        $matcher = new RoadMatcher();

        $distance = $matcher->distanceToRoad(-6.4999, 107.7050, $road);

        $this->assertGreaterThan(10, $distance);
        $this->assertLessThan(12, $distance);
    }

    public function test_it_measures_far_points_without_snapping_them_to_a_road(): void
    {
        $road = new RoadSegment([
            'geometry' => [
                'type' => 'LineString',
                'coordinates' => [
                    [107.7000, -6.5000],
                    [107.7100, -6.5000],
                ],
            ],
        ]);

        $this->assertGreaterThan(100, (new RoadMatcher())->distanceToRoad(-6.4990, 107.7050, $road));
    }
}
