<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Tests\TestCase;

class AdminPageRoutesTest extends TestCase
{
    public function test_admin_can_render_each_separate_module_page(): void
    {
        $admin = new User(['nama' => 'Admin Uji', 'username' => 'admin-uji']);
        $admin->setAttribute('id', 1);
        $admin->setRelation('role', new Role(['nama_jabatan' => 'Admin']));
        $this->actingAs($admin);

        foreach ([
            '/admin/dashboard',
            '/admin/road-map',
            '/admin/petugas',
            '/admin/damage-reports',
            '/admin/verifications',
            '/admin/assignments',
            '/admin/field-surveys',
            '/admin/road-handlings',
            '/admin/handling-documents',
            '/admin/reports',
            '/admin/profile',
        ] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee('RODAS PUPR')
                ->assertSee('admin-confirm-dialog');
        }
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
