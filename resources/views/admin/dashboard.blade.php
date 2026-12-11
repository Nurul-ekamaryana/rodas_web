@extends('admin.layout')

@section('page-actions')
    <a href="{{ route('admin.assignments') }}" class="inline-flex items-center justify-center rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950">Kelola penugasan</a>
@endsection

@section('content')
    <div id="dashboard-api-error" class="mb-5 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section class="rounded-2xl bg-[#0b1f3a] px-5 py-7 text-white shadow-sm sm:px-7">
        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">RODAS PUPR · Kabupaten Subang</p>
        <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Selamat datang, {{ $user->nama }}</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-blue-100/80">Kelola penugasan surveyor dan pantau laporan hasil pemeriksaan jalan yang dikirim dari lapangan.</p>
    </section>

    <section aria-label="Ringkasan penugasan dan laporan" class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Penugasan aktif</p>
            <p id="stat-active-assignments" class="mt-3 text-3xl font-semibold text-slate-950">—</p>
            <p class="mt-2 text-xs text-slate-500">ditugaskan atau sedang berjalan</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Penugasan selesai</p>
            <p id="stat-completed-assignments" class="mt-3 text-3xl font-semibold text-emerald-700">—</p>
            <p class="mt-2 text-xs text-slate-500">diselesaikan oleh surveyor</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Laporan hasil survei</p>
            <p id="stat-survey-results" class="mt-3 text-3xl font-semibold text-blue-900">—</p>
            <p class="mt-2 text-xs text-slate-500">dikirim melalui penugasan</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-medium text-slate-500">Surveyor aktif</p>
            <p id="stat-active-petugas" class="mt-3 text-3xl font-semibold text-slate-950">—</p>
            <p class="mt-2 text-xs text-slate-500">siap menerima penugasan</p>
        </article>
    </section>

    <section class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div>
                <h2 class="text-lg font-semibold text-slate-950">Laporan hasil terbaru</h2>
                <p class="mt-1 text-sm text-slate-500">Hasil survei yang dikirim surveyor melalui tugas lapangan.</p>
            </div>
            <a href="{{ route('admin.survey-results') }}" class="text-sm font-semibold text-blue-900 hover:underline">Semua laporan <span aria-hidden="true">→</span></a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3">Surveyor</th><th class="px-5 py-3">Ruas jalan</th><th class="px-5 py-3">Kondisi</th><th class="px-5 py-3">Waktu laporan</th></tr>
                </thead>
                <tbody id="dashboard-recent-surveys" class="divide-y divide-slate-100">
                    <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">Memuat laporan…</td></tr>
                </tbody>
            </table>
        </div>
        <div id="dashboard-surveys-empty" class="hidden px-5 py-10 text-center text-sm text-slate-500">Belum ada laporan hasil penugasan yang masuk.</div>
    </section>
@endsection
