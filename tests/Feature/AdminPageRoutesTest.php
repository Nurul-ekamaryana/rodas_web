<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class AdminPageRoutesTest extends TestCase
{
    public function test_admin_can_render_the_simplified_workflow_pages(): void
    {
        $admin = new User(['nama' => 'Admin Uji', 'username' => 'admin-uji']);
        $admin->setAttribute('id', 1);
        $admin->setRelation('role', new Role(['nama_jabatan' => 'Admin']));
        $this->actingAs($admin);

        foreach ([
            '/admin/dashboard',
            '/admin/petugas',
            '/admin/assignments',
            '/admin/survey-results',
            '/admin/profile',
        ] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('RODAS PUPR')
                ->assertSee('admin-confirm-dialog');
        }

        $this->get('/admin/survey-results')
            ->assertOk()
            ->assertSee('Ekspor Excel (CSV)')
            ->assertSee(route('admin.survey-results.export'));
    }

    public function test_removed_admin_feature_pages_are_no_longer_routed(): void
    {
        $admin = new User(['nama' => 'Admin Uji', 'username' => 'admin-uji']);
        $admin->setAttribute('id', 1);
        $admin->setRelation('role', new Role(['nama_jabatan' => 'Admin']));
        $this->actingAs($admin);

        foreach ([
            '/admin/road-map',
            '/admin/damage-reports',
            '/admin/verifications',
            '/admin/field-surveys',
            '/admin/road-handlings',
            '/admin/handling-documents',
            '/admin/reports',
            '/admin/petugas/monitoring',
        ] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }

    public function test_assignment_page_loads_leaflet_for_the_road_picker(): void
    {
        $admin = new User(['nama' => 'Admin Uji', 'username' => 'admin-uji']);
        $admin->setAttribute('id', 1);
        $admin->setRelation('role', new Role(['nama_jabatan' => 'Admin']));
        $this->actingAs($admin);

        $this->get('/admin/assignments')
            ->assertOk()
            ->assertSee('leaflet@1.9.4/dist/leaflet.css')
            ->assertSee('leaflet@1.9.4/dist/leaflet.js');
    }

    public function test_non_admin_user_cannot_open_admin_pages(): void
    {
        $petugas = new User(['nama' => 'Petugas Uji', 'username' => 'petugas-uji']);
        $petugas->setAttribute('id', 2);
        $petugas->setRelation('role', new Role(['nama_jabatan' => 'Petugas']));
        $this->actingAs($petugas);

        $this->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }
}
