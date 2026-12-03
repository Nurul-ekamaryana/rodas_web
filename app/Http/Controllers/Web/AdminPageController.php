<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AdminPageController extends Controller
{
    private const MODULES = [
        'petugas' => [
            'title' => 'Data Petugas',
            'description' => 'Kelola akun dan informasi petugas lapangan.',
            'activePage' => 'petugas',
        ],
        'reports' => [
            'title' => 'Laporan Kerusakan',
            'description' => 'Tinjau dan kelola laporan kerusakan jalan.',
            'activePage' => 'damage-reports',
        ],
        'verifications' => [
            'title' => 'Verifikasi Laporan',
            'description' => 'Periksa bukti dan putuskan laporan yang menunggu verifikasi.',
            'activePage' => 'verifications',
        ],
        'assignments' => [
            'title' => 'Penugasan Surveyor',
            'description' => 'Buat penugasan dan pantau tindak lanjut di lapangan.',
            'activePage' => 'assignments',
        ],
        'surveys' => [
            'title' => 'Hasil Survei',
            'description' => 'Tinjau hasil survei dan status verifikasinya.',
            'activePage' => 'field-surveys',
        ],
        'handlings' => [
            'title' => 'Penanganan Jalan',
            'description' => 'Pantau progres dan informasi pekerjaan penanganan.',
            'activePage' => 'road-handlings',
        ],
        'documents' => [
            'title' => 'Dokumentasi',
            'description' => 'Telusuri, unggah, dan kelola dokumentasi pekerjaan.',
            'activePage' => 'handling-documents',
        ],
    ];

    public function dashboard(Request $request)
    {
        return view('admin.dashboard', $this->pageData($request, 'dashboard', 'Dashboard', 'Ringkasan kondisi sistem dan aktivitas operasional.', 'dashboard'));
    }

    public function roadMap(Request $request)
    {
        return view('admin.road-map', $this->pageData($request, 'road-map', 'Peta Kondisi Jalan', 'Jaringan jalan dan laporan kerusakan di Kabupaten Subang.', 'road-map'));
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

    public function reports(Request $request)
    {
        return view('admin.reports', $this->pageData($request, 'reports', 'Laporan dan Rekapitulasi', 'Ringkasan data operasional berdasarkan data yang tersimpan.', 'reports'));
    }

    public function profile(Request $request)
    {
        return view('admin.profile', $this->pageData($request, 'profile', 'Profil Admin', 'Informasi akun Admin yang sedang digunakan.', 'profile'));
    }

    public function petugasMonitoring(Request $request)
    {
        return view('admin.petugas-monitoring', $this->pageData(
            $request,
            'petugas-monitoring',
            'Monitoring Petugas',
            'Pantau progres penugasan dan lokasi survei terakhir yang dikirim Petugas.',
            'petugas-monitoring',
        ));
    }

    public function petugasDetail(Request $request, int $petugas)
    {
        return view('admin.petugas-detail', $this->pageData(
            $request,
            'petugas-detail',
            'Detail Petugas',
            'Profil, aktivitas, laporan, survei, dan dokumentasi Petugas.',
            'petugas',
        ) + ['petugasId' => $petugas]);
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
