<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminPageController extends Controller
{
    private const MODULES = [
        'petugas' => [
            'title' => 'Data Petugas',
            'description' => 'Kelola akun surveyor yang dapat menerima penugasan.',
            'activePage' => 'petugas',
        ],
        'assignments' => [
            'title' => 'Penugasan Surveyor',
            'description' => 'Tentukan surveyor, ruas jalan, instruksi, dan tenggat penugasan.',
            'activePage' => 'assignments',
        ],
        'surveys' => [
            'title' => 'Laporan Hasil Penugasan',
            'description' => 'Lihat hasil survei, kondisi jalan, foto, dan lokasi yang dikirim surveyor.',
            'activePage' => 'survey-results',
        ],
    ];

    public function dashboard(Request $request)
    {
        return view('admin.dashboard', $this->pageData($request, 'dashboard', 'Dashboard', 'Ringkasan kondisi sistem dan aktivitas operasional.', 'dashboard'));
    }

    public function module(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $definition = self::MODULES[$module];

        return view('admin.module', $this->pageData(
            $request,
            'module',
            $definition['title'],
            $definition['description'],
            $definition['activePage'],
        ) + ['module' => $module]);
    }

    public function profile(Request $request)
    {
        return view('admin.profile', $this->pageData($request, 'profile', 'Profil Admin', 'Informasi akun Admin yang sedang digunakan.', 'profile'));
    }

    private function pageData(Request $request, string $adminPage, string $pageTitle, string $pageDescription, string $activePage): array
    {
        return [
            'user' => $request->user()->loadMissing('role'),
            'adminPage' => $adminPage,
            'pageTitle' => $pageTitle,
            'pageDescription' => $pageDescription,
            'activePage' => $activePage,
        ];
    }
}
