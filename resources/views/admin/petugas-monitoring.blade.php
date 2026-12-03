@extends('admin.layout')

@section('content')
    <div id="monitoring-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section id="monitoring-stats" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Total Petugas</p><p data-stat="total_petugas" class="mt-2 text-3xl font-semibold text-slate-950">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Akun aktif</p><p data-stat="active_petugas" class="mt-2 text-3xl font-semibold text-emerald-800">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Petugas dengan tugas aktif</p><p data-stat="petugas_with_assignments" class="mt-2 text-3xl font-semibold text-blue-900">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Belum dimulai</p><p data-stat="tasks_not_started" class="mt-2 text-3xl font-semibold text-amber-700">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Sedang dikerjakan</p><p data-stat="tasks_in_progress" class="mt-2 text-3xl font-semibold text-amber-700">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm text-slate-500">Tugas selesai</p><p data-stat="tasks_completed" class="mt-2 text-3xl font-semibold text-emerald-800">—</p></article>
    </section>

    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2">
            <label class="text-xs font-medium text-slate-700">Cari nama Petugas
                <input id="monitoring-search" type="search" placeholder="Nama atau username" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </label>
            <label class="text-xs font-medium text-slate-700">Status tugas
                <select id="monitoring-status" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua status</option><option value="assigned">Ditugaskan</option><option value="in_progress">Berjalan</option><option value="completed">Selesai</option><option value="cancelled">Dibatalkan</option>
                </select>
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Petugas / penugasan</th><th class="px-4 py-3">Lokasi survei terakhir</th><th class="px-4 py-3">Waktu mulai</th><th class="px-4 py-3">Waktu selesai</th><th class="px-4 py-3">Status tugas</th></tr>
                </thead>
                <tbody id="monitoring-rows" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <div id="monitoring-loading" class="px-6 py-10 text-center text-sm text-slate-500">Memuat aktivitas Petugas…</div>
        <div id="monitoring-empty" class="hidden px-6 py-12 text-center text-sm text-slate-500">Tidak ada aktivitas yang cocok dengan filter ini.</div>
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p id="monitoring-pagination-label" class="text-xs text-slate-500"></p>
            <div class="flex gap-2">
                <button id="monitoring-previous" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Sebelumnya</button>
                <button id="monitoring-next" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </section>
    <p class="mt-3 text-xs leading-5 text-slate-500">Lokasi hanya menampilkan koordinat yang dikirim bersama hasil survei atau laporan, bukan pelacakan GPS real-time.</p>
@endsection
