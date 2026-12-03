@extends('admin.layout')

@section('content')
    <div id="map-api-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="grid gap-4 border-b border-slate-200 p-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end lg:p-5">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <label class="block text-xs font-medium text-slate-700">
                    Cari ruas
                    <input id="road-search" type="search" placeholder="Nomor atau nama ruas" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                </label>
                <label class="block text-xs font-medium text-slate-700">
                    Klasifikasi jalan
                    <select id="road-status-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                        <option value="">Semua klasifikasi</option>
                    </select>
                </label>
                <label class="block text-xs font-medium text-slate-700">
                    Kondisi
                    <select id="road-condition-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                        <option value="">Semua kondisi</option>
                        <option value="baik">Baik</option>
                        <option value="sedang">Sedang</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                        <option value="unassessed">Belum Dinilai</option>
                    </select>
                </label>
                <div class="block text-xs font-medium text-slate-700">
                    Periode laporan
                    <div class="mt-1.5 flex gap-2">
                        <input id="report-from" type="date" aria-label="Dari tanggal" class="min-w-0 w-1/2 rounded-lg border border-slate-300 px-2 py-2.5 text-xs focus:border-blue-900 focus:outline-none">
                        <input id="report-to" type="date" aria-label="Sampai tanggal" class="min-w-0 w-1/2 rounded-lg border border-slate-300 px-2 py-2.5 text-xs focus:border-blue-900 focus:outline-none">
                    </div>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input id="show-roads" type="checkbox" checked class="rounded border-slate-300 text-blue-900 focus:ring-blue-900">Jaringan</label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-600"><input id="show-reports" type="checkbox" checked class="rounded border-slate-300 text-blue-900 focus:ring-blue-900">Laporan</label>
                <button id="apply-map-filters" type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Terapkan tanggal</button>
            </div>
        </div>
        <div class="grid lg:grid-cols-[minmax(0,1fr)_260px]">
            <div class="relative">
                <div id="road-map" data-geojson-url="{{ asset('data/jaringan-jalan-subang.geojson') }}" class="h-[65vh] min-h-[420px] w-full bg-slate-100 lg:h-[calc(100vh-285px)]" aria-label="Peta interaktif Kabupaten Subang"></div>
                <div id="map-loading" class="absolute left-4 top-4 z-[500] rounded-lg border border-slate-200 bg-white/95 px-3 py-2 text-xs font-medium text-slate-600 shadow-sm">Memuat jaringan jalan…</div>
            </div>
            <aside class="border-t border-slate-200 p-4 lg:border-l lg:border-t-0">
                <h2 class="text-sm font-semibold text-slate-900">Legenda kondisi</h2>
                <ul class="mt-3 space-y-2.5 text-sm text-slate-600">
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-emerald-600"></span>Baik</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-yellow-500"></span>Sedang</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-orange-500"></span>Rusak Ringan</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-red-600"></span>Rusak Berat</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-slate-400"></span>Belum Dinilai</li>
                    <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full border-2 border-white bg-blue-700 shadow"></span>Laporan kerusakan</li>
                </ul>
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-xs font-medium text-slate-500">Ruas terlihat</p>
                    <p id="map-count" class="mt-1 text-xl font-semibold text-slate-950">—</p>
                    <p id="map-backend-status" class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">Memuat sinkronisasi data…</p>
                </div>
                <p class="mt-5 text-xs leading-5 text-slate-500">Kondisi ruas ditampilkan berdasarkan hasil survei terverifikasi terakhir. Ruas tanpa survei tetap berstatus belum dinilai.</p>
            </aside>
        </div>
    </section>
@endsection
