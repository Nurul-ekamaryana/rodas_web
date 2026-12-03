<?php

namespace Database\Seeders;


use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {
        $now = now();

        DB::table('roles')->updateOrInsert(
            ['nama_jabatan' => 'admin'],
            ['created_at' => $now, 'updated_at' => $now]
        );

        DB::table('roles')->updateOrInsert(
            ['nama_jabatan' => 'petugas'],
            ['created_at' => $now, 'updated_at' => $now]
        );

        $adminRoleId = DB::table('roles')->where('nama_jabatan', 'admin')->value('id');
        $petugasRoleId = DB::table('roles')->where('nama_jabatan', 'petugas')->value('id');

        DB::table('users')->updateOrInsert(
            ['username' => 'admin'],
            [
                'nama' => 'admin',
                'email' => 'admin@pupr.local',
                'password' => Hash::make('password123'),
                'notlp' => '0896667543',
                'alamat' => 'subang,jawabarat',
                'id_jabatan' => $adminRoleId,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table('users')->updateOrInsert(
            ['username' => 'petugas'],
            [
                'nama' => 'petugas',
                'email' => 'petugas@pupr.local',
                'password' => Hash::make('password123'),
                'notlp' => '08966456',
                'alamat' => 'subang,jawabarat',
                'id_jabatan' => $petugasRoleId,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }
}
