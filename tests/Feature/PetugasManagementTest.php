<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\DamageReport;
use App\Models\Role;
use App\Models\RoadHandling;
use App\Models\RoadSegment;
use App\Models\HandlingDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PetugasManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_petugas_with_fixed_role_and_confirmed_password(): void
    {
        [$admin] = $this->createUsers();
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/petugas', [
            'nama' => 'Petugas Baru',
            'username' => 'petugas-baru',
            'email' => 'petugas.baru@example.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
        ])->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.role.nama_jabatan', 'petugas');

        $this->postJson('/api/admin/petugas', [
            'nama' => 'Petugas Tidak Sah',
            'username' => 'petugas-tidak-sah',
            'email' => 'petugas.tidak-sah@example.test',
            'password' => 'SecurePassword123',
            'password_confirmation' => 'SecurePassword123',
            'id_jabatan' => $admin->id_jabatan,
        ])->assertUnprocessable();

        $this->postJson('/api/admin/petugas', [
            'nama' => 'Petugas Tanpa Konfirmasi',
            'username' => 'petugas-tanpa-konfirmasi',
            'email' => 'petugas.tanpa@example.test',
            'password' => 'SecurePassword123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_disabling_petugas_revokes_tokens_and_blocks_mobile_login(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $plainTextToken = $petugas->createToken('mobile')->plainTextToken;
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/petugas/{$petugas->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/login', [
            'username' => $petugas->username,
            'password' => 'password',
            'portal' => 'mobile',
        ])->assertForbidden();

        Auth::forgetGuards();
        $this->withToken($plainTextToken)->getJson('/api/petugas/assignments')->assertUnauthorized();
    }

    public function test_assignment_cannot_be_completed_by_admin_and_cancellation_keeps_history(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'instruction' => 'Survei ruas uji',
        ]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/admin/assignments/{$assignment->id}", [
            'status' => 'completed',
        ])->assertUnprocessable();
        $this->patchJson("/api/admin/assignments/{$assignment->id}/cancel")->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('assignments', [
            'id' => $assignment->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_admin_cannot_reassign_started_assignment(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $otherPetugas = User::create([
            'nama' => 'Petugas Kedua',
            'username' => 'petugas-kedua',
            'email' => 'petugas.kedua@example.test',
            'password' => Hash::make('password'),
            'id_jabatan' => $petugas->id_jabatan,
        ]);
        $road = \App\Models\RoadSegment::create([
            'road_number' => 'TEST-ASSIGN-1',
            'road_name' => 'Ruas penugasan uji',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'road_segment_id' => $road->id,
            'instruction' => 'Survei ruas uji',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/admin/assignments/{$assignment->id}", [
            'petugas_id' => $otherPetugas->id,
        ])->assertConflict();

        $this->assertSame($petugas->id, $assignment->fresh()->petugas_id);
    }

    public function test_admin_changes_password_through_separate_endpoint(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $petugas->createToken('mobile');
        Sanctum::actingAs($admin);

        $this->patchJson("/api/admin/petugas/{$petugas->id}", [
            'password' => 'AnotherSecure123',
            'password_confirmation' => 'AnotherSecure123',
        ])->assertUnprocessable();

        $this->patchJson("/api/admin/petugas/{$petugas->id}/password", [
            'password' => 'AnotherSecure123',
            'password_confirmation' => 'AnotherSecure123',
        ])->assertOk();

        $this->assertTrue(Hash::check('AnotherSecure123', $petugas->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_petugas_cannot_upload_documents_for_another_petugas_handling(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $otherPetugas = User::create([
            'nama' => 'Petugas Lain',
            'username' => 'petugas-lain',
            'email' => 'petugas.lain@example.test',
            'password' => Hash::make('password'),
            'id_jabatan' => $petugas->id_jabatan,
        ]);
        $road = RoadSegment::create([
            'road_number' => 'TEST-DOC-1',
            'road_name' => 'Ruas dokumentasi uji',
            'road_status' => 'Jalan Kabupaten',
            'length_km' => 1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[107.5, -6.5], [107.6, -6.5]]],
        ]);
        $handling = RoadHandling::create([
            'road_segment_id' => $road->id,
            'assigned_to' => $petugas->id,
            'created_by' => $admin->id,
            'handling_type' => 'Perbaikan',
            'description' => 'Pekerjaan uji',
        ]);
        Storage::fake('local');
        Sanctum::actingAs($otherPetugas);
        $this->getJson('/api/petugas/assignments')->assertOk();

        $this->post("/api/petugas/road-handlings/{$handling->id}/documents", [
            'file' => UploadedFile::fake()->image('progress.jpg'),
            'category' => 'progress',
        ])->assertNotFound();

        $this->assertSame(0, HandlingDocument::count());
    }

    public function test_admin_petugas_pages_render_for_admin(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $this->actingAs($admin)
            ->get('/admin/petugas/monitoring')
            ->assertOk();

        $this->get("/admin/petugas/{$petugas->id}")
            ->assertOk();
    }

    public function test_admin_report_update_cannot_rewrite_submitted_report_content(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $report = DamageReport::create([
            'user_id' => $petugas->id,
            'damage_type' => 'Lubang',
            'latitude' => -6.5,
            'longitude' => 107.5,
        ]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/admin/reports/{$report->id}", [
            'damage_type' => 'Retak',
        ])->assertConflict();

        $this->assertSame('Lubang', $report->fresh()->damage_type);
    }

    public function test_petugas_detail_activity_is_ordered_and_contains_only_recorded_coordinates(): void
    {
        [$admin, $petugas] = $this->createUsers();
        Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'instruction' => 'Survei ruas uji',
        ]);
        DamageReport::create([
            'user_id' => $petugas->id,
            'damage_type' => 'Lubang',
            'latitude' => -6.5,
            'longitude' => 107.5,
        ])->forceFill(['created_at' => now()->addSecond()])->save();
        Sanctum::actingAs($admin);

        $this->getJson("/api/admin/petugas/{$petugas->id}/activity")
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.activity_type', 'damage_report')
            ->assertJsonPath('data.data.0.latitude', -6.5);
    }

    public function test_monitoring_lists_only_survey_coordinates_actually_submitted(): void
    {
        [$admin, $petugas] = $this->createUsers();
        $assignment = Assignment::create([
            'petugas_id' => $petugas->id,
            'assigned_by' => $admin->id,
            'instruction' => 'Survei ruas uji',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);
        \App\Models\FieldSurvey::create([
            'assignment_id' => $assignment->id,
            'user_id' => $petugas->id,
            'condition' => 'baik',
            'latitude' => -6.5,
            'longitude' => 107.5,
            'surveyed_at' => now(),
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/petugas/monitoring')
            ->assertOk()
            ->assertJsonPath('stats.tasks_in_progress', 1)
            ->assertJsonPath('data.data.0.surveys.0.latitude', '-6.5000000');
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
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'id_jabatan' => $adminRole->id,
        ]);
        $petugas = User::create([
            'nama' => 'Petugas Uji',
            'username' => 'petugas-test',
            'email' => 'petugas@example.test',
            'password' => Hash::make('password'),
            'id_jabatan' => $petugasRole->id,
        ]);

        return [$admin, $petugas];
    }
}
