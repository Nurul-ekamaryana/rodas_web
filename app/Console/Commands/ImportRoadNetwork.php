<?php

namespace App\Console\Commands;

use App\Models\RoadSegment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportRoadNetwork extends Command
{
    protected $signature = 'rodas:import-road-network {path? : Path to the source GeoJSON} {--dry-run : Validate the source without writing to the database}';

    protected $description = 'Import the Subang road network GeoJSON without deleting existing records';

    public function handle(): int
    {
        $path = $this->argument('path') ?: public_path('data/jaringan-jalan-subang.geojson');
        if (!is_file($path) || !is_readable($path)) {
            $this->error("GeoJSON file is not readable: {$path}");

            return self::FAILURE;
        }

        try {
            $collection = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            $this->error('GeoJSON is invalid: '.$exception->getMessage());

            return self::FAILURE;
        }

        if (($collection['type'] ?? null) !== 'FeatureCollection' || !is_array($collection['features'] ?? null)) {
            $this->error('GeoJSON must be a FeatureCollection.');

            return self::FAILURE;
        }

        $records = [];
        foreach ($collection['features'] as $index => $feature) {
            $properties = $feature['properties'] ?? [];
            $geometry = $feature['geometry'] ?? [];
            $length = str_replace(',', '.', (string) ($properties['Panjang_KM'] ?? ''));
            $validated = Validator::make([
                'road_number' => $properties['NO_RUAS_1'] ?? null,
                'road_name' => $properties['NM_RUAS_1'] ?? null,
                'road_status' => $properties['Status_1'] ?? null,
                'length_km' => $length,
                'geometry' => $geometry,
            ], [
                'road_number' => ['required', 'string', 'max:255'],
                'road_name' => ['required', 'string', 'max:255'],
                'road_status' => ['required', 'string', 'max:255'],
                'length_km' => ['required', 'numeric', 'min:0'],
                'geometry.type' => ['required', 'in:LineString'],
                'geometry.coordinates' => ['required', 'array', 'min:2'],
                'geometry.coordinates.*' => ['required', 'array', 'size:2'],
                'geometry.coordinates.*.0' => ['required', 'numeric', 'between:-180,180'],
                'geometry.coordinates.*.1' => ['required', 'numeric', 'between:-90,90'],
            ])->validate();

            $records[] = [
                'road_number' => $validated['road_number'],
                'road_name' => $validated['road_name'],
                'road_status' => $validated['road_status'],
                'length_km' => $validated['length_km'],
                'geometry' => $validated['geometry'],
            ];
        }

        if (count($records) !== 298) {
            $this->error('Import stopped: expected all 298 source roads, found '.count($records).'.');

            return self::FAILURE;
        }
        if (count(array_unique(array_column($records, 'road_number'))) !== count($records)) {
            $this->error('Import stopped: the source contains duplicate road numbers.');

            return self::FAILURE;
        }
        if ($this->option('dry-run')) {
            $this->info('Validation passed for all '.count($records).' source roads. No database rows were changed.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($records): void {
            foreach ($records as $record) {
                RoadSegment::updateOrCreate(
                    ['road_number' => $record['road_number']],
                    $record,
                );
            }
        });

        $this->info('Imported or updated '.count($records).' road segments from the source GeoJSON.');

        return self::SUCCESS;
    }
}
