@extends('admin.layout')

@section('page-actions')
    <a href="{{ route('admin.petugas') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali ke Data Petugas</a>
@endsection

@section('content')
    <div id="petugas-detail-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section id="petugas-profile" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <p class="text-sm text-slate-500">Memuat profil Petugas…</p>
    </section>
    <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto border-b border-slate-200">
            <nav id="petugas-tabs" class="flex min-w-max gap-1 px-3 pt-3" aria-label="Detail aktivitas Petugas">
                <button type="button" data-section="assignments" class="rounded-t-lg border-b-2 border-[#0b1f3a] px-4 py-2.5 text-sm font-semibold text-[#0b1f3a]">Penugasan</button>
                <button type="button" data-section="reports" class="rounded-t-lg border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-slate-500">Laporan</button>
                <button type="button" data-section="surveys" class="rounded-t-lg border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-slate-500">Hasil survei</button>
                <button type="button" data-section="documents" class="rounded-t-lg border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-slate-500">Dokumentasi</button>
                <button type="button" data-section="activity" class="rounded-t-lg border-b-2 border-transparent px-4 py-2.5 text-sm font-medium text-slate-500">Riwayat aktivitas</button>
            </nav>
        </div>
        <div id="petugas-records-loading" class="px-6 py-10 text-center text-sm text-slate-500">Memuat data…</div>
        <div id="petugas-records-empty" class="hidden px-6 py-10 text-center text-sm text-slate-500">Belum ada data untuk ditampilkan.</div>
        <div id="petugas-records" class="overflow-x-auto"></div>
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p id="petugas-records-pagination" class="text-xs text-slate-500"></p>
            <div class="flex gap-2">
                <button id="petugas-records-previous" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Sebelumnya</button>
                <button id="petugas-records-next" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </section>
@endsection
