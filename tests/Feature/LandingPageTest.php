<?php

namespace Tests\Feature;

use App\Models\RoadSegment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_summary_uses_current_database_data(): void
    {
        RoadSegment::create([
            'road_number' => 'LANDING-1',
            'road_name' => 'Ruas uji landing',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 2.5,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('summary', fn (array $summary) => $summary['road_count'] === 1
                && $summary['road_length_km'] === 2.5
                && $summary['unassessed_road_count'] === 1
                && $summary['report_count'] === 0);
    }
}
