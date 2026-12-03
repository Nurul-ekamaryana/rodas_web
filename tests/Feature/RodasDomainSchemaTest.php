<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\DamageReport;
use App\Models\FieldSurvey;
use App\Models\Role;
use App\Models\RoadHandling;
use App\Models\RoadSegment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RodasDomainSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_lifecycle_and_verification_status_are_independent(): void
    {
        [$admin] = $this->createUsers();
        $reporter = User::where('username', 'petugas-test')->firstOrFail();
        $report = DamageReport::create([
            'user_id' => $reporter->id,
            'damage_type' => 'Lubang',
            'latitude' => -6.5,
            'longitude' => 107.5,
        ]);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/reports/{$report->id}/verification", [
            'verification_status' => 'verified',
        ])->assertOk()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.verification_status', 'verified');

        $this->putJson("/api/admin/reports/{$report->id}", [
            'status' => 'resolved',
        ])->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.verification_status', 'verified');
    }

    public function test_survey_status_is_independent_from_verification_status(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'instruction' => 'Survei ruas uji',
        ]);
        $survey = FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'condition' => 'baik',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'surveyed_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/field-surveys/{$survey->id}/verification", [
            'verification_status' => 'verified',
        ])->assertOk()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.verification_status', 'verified');
    }

    public function test_handling_type_and_document_category_are_persisted(): void
    {
        [$admin] = $this->createUsers();
        $road = RoadSegment::create([
            'road_number' => 'TEST-1',
            'road_name' => 'Ruas uji',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);
        $handling = RoadHandling::create([
            'road_segment_id' => $road->id,
            'created_by' => $admin->id,
            'handling_type' => 'Penambalan',
            'description' => 'Perbaikan lubang',
        ]);
        Storage::fake('local');
        Sanctum::actingAs($admin);

        $this->post("/api/admin/road-handlings/{$handling->id}/documents", [
            'file' => UploadedFile::fake()->image('before.png'),
            'category' => 'before',
            'caption' => 'Kondisi sebelum pekerjaan',
        ])->assertCreated();

        $this->assertDatabaseHas('handling_documents', [
            'road_handling_id' => $handling->id,
            'category' => 'before',
            'caption' => 'Kondisi sebelum pekerjaan',
        ]);
    }

    public function test_petugas_with_role_id_one_cannot_access_admin_dashboard(): void
    {
        $petugasRole = Role::create(['nama_jabatan' => 'petugas']);
        Role::create(['nama_jabatan' => 'admin']);
        $petugas = User::create([
            'nama' => 'Petugas Uji',
            'username' => 'petugas-role-one',
            'password' => bcrypt('password'),
            'id_jabatan' => $petugasRole->id,
        ]);

        $this->actingAs($petugas)
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }

    public function test_gis_queries_count_only_verified_survey_conditions(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $road = RoadSegment::create([
            'road_number' => 'TEST-GIS-1',
            'road_name' => 'Ruas GIS uji',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Survei ruas GIS uji',
        ]);
        FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'road_segment_id' => $road->id,
            'condition' => 'rusak_berat',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'surveyed_at' => now(),
            'verification_status' => 'verified',
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.roads.count', 1)
            ->assertJsonPath('data.roads.conditions.rusak_berat', 1)
            ->assertJsonPath('data.roads.unassessed', 0);

        $this->getJson('/api/admin/gis/roads')
            ->assertOk()
            ->assertJsonPath('features.0.properties.condition', 'rusak_berat')
            ->assertJsonPath('features.0.geometry.type', 'LineString');
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function createUsers(): array
    {
        $adminRole = Role::create(['nama_jabatan' => 'admin']);
        $petugasRole = Role::create(['nama_jabatan' => 'petugas']);

        $admin = User::create([
            'nama' => 'Admin Uji',
            'username' => 'admin-test',
            'password' => bcrypt('password'),
            'id_jabatan' => $adminRole->id,
        ]);
        $petugas = User::create([
            'nama' => 'Petugas Uji',
            'username' => 'petugas-test',
            'password' => bcrypt('password'),
            'id_jabatan' => $petugasRole->id,
        ]);

        return [$admin, $petugas];
    }
}
