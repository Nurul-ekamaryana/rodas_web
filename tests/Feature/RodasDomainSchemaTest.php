<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\FieldSurvey;
use App\Models\Role;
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

    public function test_assignment_survey_is_submitted_and_visible_to_admin_without_verification(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $road = $this->createRoad();
        Sanctum::actingAs($admin);

        $assignmentResponse = $this->postJson('/api/admin/assignments', [
            'petugas_id' => $petugas->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Periksa kondisi ruas dan kirim foto temuan.',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'assigned');
        $assignmentId = $assignmentResponse->json('data.id');

        Sanctum::actingAs($petugas);
        $this->postJson("/api/petugas/assignments/{$assignmentId}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        Storage::fake('local');
        $surveyResponse = $this->post("/api/petugas/assignments/{$assignmentId}/surveys", [
            'condition' => 'rusak_berat',
            'damage_type' => 'Lubang',
            'severity' => 'berat',
            'description' => 'Lubang besar di lajur kiri.',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'image' => UploadedFile::fake()->image('survey.jpg'),
        ])->assertCreated()
            ->assertJsonPath('data.status', 'submitted');
        $surveyId = $surveyResponse->json('data.id');

        $this->postJson("/api/petugas/assignments/{$assignmentId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        Sanctum::actingAs($admin);
        $surveyListResponse = $this->getJson('/api/admin/field-surveys?per_page=5')
            ->assertOk()
            ->assertJsonPath('data.0.id', $surveyId)
            ->assertJsonPath('data.0.assignment_id', $assignmentId)
            ->assertJsonPath('data.0.condition', 'rusak_berat')
            ->assertJsonPath('data.0.road_segment.road_name', $road->road_name);
        $this->assertArrayNotHasKey('verification_status', $surveyListResponse->json('data.0'));

        $surveyDetailResponse = $this->getJson("/api/admin/field-surveys/{$surveyId}")
            ->assertOk()
            ->assertJsonPath('data.description', 'Lubang besar di lajur kiri.')
            ->assertJsonPath('data.assignment.instruction', 'Periksa kondisi ruas dan kirim foto temuan.');
        $this->assertArrayNotHasKey('verification_status', $surveyDetailResponse->json('data'));
        $this->get("/api/admin/field-surveys/{$surveyId}/photo")->assertOk();
        $this->patchJson("/api/admin/field-surveys/{$surveyId}/verification", [
            'verification_status' => 'verified',
        ])->assertNotFound();

        $this->assertDatabaseHas('field_surveys', [
            'id' => $surveyId,
            'status' => 'submitted',
            'verification_status' => 'pending',
        ]);
    }

    public function test_new_assignments_require_a_road_segment(): void
    {
        [$admin, $petugas] = $this->createUsers();
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/assignments', [
            'petugas_id' => $petugas->id,
            'instruction' => 'Survei ruas.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('road_segment_id');
    }

    public function test_admin_can_export_all_field_surveys_as_excel_compatible_csv(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $road = $this->createRoad();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Periksa kondisi ruas.',
        ]);
        FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'road_segment_id' => $road->id,
            'condition' => 'rusak_berat',
            'damage_type' => 'Lubang',
            'severity' => 'berat',
            'description' => '=1+1',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'surveyed_at' => now(),
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($admin)
            ->get('/admin/survey-results/export')
            ->assertOk()
            ->assertDownload('laporan-hasil-penugasan.csv')
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Nama Surveyor', $content);
        $this->assertStringContainsString('Ruas uji', $content);
        $this->assertStringContainsString("'=1+1", $content);
    }

    public function test_removed_report_and_handling_apis_are_not_available(): void
    {
        [$admin] = $this->createUsers();
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/gis/reports')->assertNotFound();
        $this->postJson('/api/admin/reports', [])->assertNotFound();
        $this->getJson('/api/admin/road-handlings')->assertNotFound();
        $this->getJson('/api/petugas/road-handlings')->assertNotFound();
    }

    public function test_gis_road_status_uses_latest_submitted_survey(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $road = $this->createRoad();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Survei ruas uji',
        ]);
        FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'road_segment_id' => $road->id,
            'condition' => 'rusak_berat',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'surveyed_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/gis/roads')
            ->assertOk()
            ->assertJsonPath('features.0.properties.condition', 'rusak_berat')
            ->assertJsonPath('features.0.properties.survey_count', 1);
        $this->getJson('/api/admin/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.reports.total', 1)
            ->assertJsonPath('data.assignments.active', 1);
    }

    public function test_petugas_can_load_road_network_for_the_mobile_map(): void
    {
        [, $petugas] = $this->createUsers();
        $road = $this->createRoad();
        Sanctum::actingAs($petugas);

        $this->getJson('/api/petugas/roads')
            ->assertOk()
            ->assertJsonPath('type', 'FeatureCollection')
            ->assertJsonPath('features.0.id', $road->road_number)
            ->assertJsonPath('features.0.properties.NM_RUAS_1', $road->road_name)
            ->assertJsonPath('features.0.geometry.coordinates.0.0', 107.5);
    }

    public function test_petugas_can_delete_only_their_own_survey_and_its_photo(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $otherPetugas = User::create([
            'nama' => 'Petugas Lain',
            'username' => 'petugas-lain',
            'password' => bcrypt('password'),
            'id_jabatan' => $petugas->id_jabatan,
        ]);
        $road = $this->createRoad();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Survei ruas.',
        ]);
        Storage::fake('local');
        $photoPath = UploadedFile::fake()->image('survey.jpg')->store('field-surveys', 'local');
        $survey = FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'road_segment_id' => $road->id,
            'condition' => 'baik',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'image_path' => $photoPath,
            'surveyed_at' => now(),
        ]);

        Sanctum::actingAs($otherPetugas);
        $this->deleteJson("/api/petugas/reports/{$survey->id}")->assertNotFound();
        $this->assertDatabaseHas('field_surveys', ['id' => $survey->id]);
        Storage::disk('local')->assertExists($photoPath);

        Sanctum::actingAs($petugas);
        $this->deleteJson("/api/petugas/reports/{$survey->id}")
            ->assertOk()
            ->assertJsonPath('status', true);
        $this->assertDatabaseMissing('field_surveys', ['id' => $survey->id]);
        Storage::disk('local')->assertMissing($photoPath);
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

    private function createRoad(): RoadSegment
    {
        return RoadSegment::create([
            'road_number' => 'TEST-1',
            'road_name' => 'Ruas uji',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);
    }
}
