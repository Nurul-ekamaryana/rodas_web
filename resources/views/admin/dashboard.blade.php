@extends('admin.layout')

@section('content')
    <div id="dashboard-api-error" class="mb-5 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>

    <section class="relative isolate overflow-hidden rounded-2xl bg-[#0b1f3a] px-5 py-6 text-white shadow-sm sm:px-7 sm:py-7">
        <div class="absolute -right-12 -top-20 -z-10 h-64 w-64 rounded-full border-[32px] border-white/5"></div>
        <div class="absolute -bottom-28 right-40 -z-10 h-56 w-56 rounded-full bg-white/[0.03]"></div>
        <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-blue-200">RODAS PUPR · Kabupaten Subang</p>
                <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Selamat datang, {{ $user->nama }}</h2>
                <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100/80">Pantau kondisi jaringan jalan, laporan lapangan, dan tindak lanjut penanganan dari satu ringkasan operasional.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center lg:justify-end">
                <p id="dashboard-date" class="text-sm text-blue-100"></p>
                <a href="{{ route('admin.road-map') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-[#0b1f3a] transition hover:bg-blue-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20V6.5Z"/><path d="M9 4v13.5M15 6.5V20"/></svg>
                    Buka peta kondisi jalan
                </a>
            </div>
        </div>
    </section>

    <section aria-label="Statistik ringkas" class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-5">
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Ruas jalan terdata</p>
                    <p id="stat-roads" class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">—</p>
                </div>
                <span class="rounded-lg bg-emerald-50 p-2.5 text-emerald-700" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 3 4 2 6-2 4 2v16l-4-2-6 2-4-2V3Z"/><path d="M9 5v16M15 3v16"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-500"><span id="stat-length">—</span> km total panjang ruas</p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Laporan kerusakan</p>
                    <p id="stat-total-reports" class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">—</p>
                </div>
                <span class="rounded-lg bg-amber-50 p-2.5 text-amber-700" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 9v4m0 4h.01"/><path d="M10.3 4.7 2.8 18a1.5 1.5 0 0 0 1.3 2.2h15.8a1.5 1.5 0 0 0 1.3-2.2L13.7 4.7a2 2 0 0 0-3.4 0Z"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-500"><span id="stat-pending-reports" class="font-semibold text-amber-700">—</span> menunggu verifikasi</p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Petugas aktif</p>
                    <p id="stat-active-petugas" class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">—</p>
                </div>
                <span class="rounded-lg bg-blue-50 p-2.5 text-blue-800" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5.2a3.5 3.5 0 0 1 0 6.6M17 14a5.8 5.8 0 0 1 4.5 5.7"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-500"><span id="stat-petugas">—</span> akun Petugas terdaftar</p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Penugasan aktif</p>
                    <p id="stat-active-assignments" class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">—</p>
                </div>
                <span class="rounded-lg bg-violet-50 p-2.5 text-violet-700" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 5h12M8 12h12M8 19h12"/><path d="m3 5 1 1 2-2M3 12l1 1 2-2M3 19l1 1 2-2"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-500"><span id="stat-completed-assignments">—</span> penugasan selesai</p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm font-medium text-slate-500">Penanganan berjalan</p>
                    <p id="stat-handlings" class="mt-3 text-3xl font-semibold tracking-tight text-slate-950">—</p>
                </div>
                <span class="rounded-lg bg-orange-50 p-2.5 text-orange-700" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19V5m0 14h16"/><path d="m7 15 3-4 3 2 5-6"/><path d="M15 7h3v3"/></svg>
                </span>
            </div>
            <p class="mt-2 text-xs text-slate-500">Rata-rata progres <span id="stat-handling-progress" class="font-semibold text-slate-700">—</span></p>
        </article>
    </section>

    <section class="mt-5 grid gap-5 xl:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kondisi jaringan</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-950">Kondisi ruas jalan</h2>
                    <p class="mt-1 text-sm text-slate-500">Penilaian dihitung dari survei yang sudah diverifikasi.</p>
                </div>
                <a href="{{ route('admin.road-map') }}" class="text-sm font-semibold text-blue-900 hover:underline">Buka peta <span aria-hidden="true">→</span></a>
            </div>
            <div class="mt-5 flex items-end justify-between border-b border-slate-100 pb-4">
                <div><p class="text-xs text-slate-500">Ruas dinilai</p><p id="condition-assessed" class="mt-1 text-2xl font-semibold text-slate-950">—</p></div>
                <p class="text-right text-xs text-slate-500">dari <strong id="condition-total" class="text-slate-800">—</strong> ruas terdata</p>
            </div>
            <div id="condition-chart" class="mt-5 space-y-4" aria-live="polite">
                <p class="text-sm text-slate-500">Memuat data...</p>
            </div>
            <p id="unassessed-roads" class="mt-5 rounded-lg bg-slate-50 px-3 py-2.5 text-sm text-slate-600"></p>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Aktivitas laporan</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-950">Tren laporan 30 hari</h2>
                    <p class="mt-1 text-sm text-slate-500">Jumlah laporan yang tercatat per hari.</p>
                </div>
                <a href="{{ route('admin.damage-reports') }}" class="text-sm font-semibold text-blue-900 hover:underline">Lihat laporan <span aria-hidden="true">→</span></a>
            </div>
            <div id="report-chart" class="mt-5 min-h-48" aria-live="polite">
                <p class="text-sm text-slate-500">Memuat data...</p>
            </div>
            <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-xs">
                <div class="rounded-lg bg-amber-50 px-3 py-2.5"><p class="text-amber-800">Menunggu</p><p id="stat-report-pending" class="mt-1 text-lg font-semibold text-amber-900">—</p></div>
                <div class="rounded-lg bg-emerald-50 px-3 py-2.5"><p class="text-emerald-800">Terverifikasi</p><p id="stat-report-verified" class="mt-1 text-lg font-semibold text-emerald-900">—</p></div>
                <div class="rounded-lg bg-red-50 px-3 py-2.5"><p class="text-red-800">Ditolak</p><p id="stat-report-rejected" class="mt-1 text-lg font-semibold text-red-900">—</p></div>
            </div>
        </article>
    </section>

    <section class="mt-5 grid gap-5 xl:grid-cols-[1.25fr_0.75fr]">
        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-200 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sebaran wilayah</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-950">Jaringan jalan dan laporan</h2>
                    <p class="mt-1 text-sm text-slate-500">Peta ringkas tersinkron dengan data ruas dan laporan di backend.</p>
                </div>
                <a href="{{ route('admin.road-map') }}" class="inline-flex items-center justify-center rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-950">Peta lengkap</a>
            </div>
            <div id="dashboard-mini-map" data-geojson-url="{{ asset('data/jaringan-jalan-subang.geojson') }}" class="h-72 w-full bg-slate-100 sm:h-80" aria-label="Peta mini jaringan jalan"></div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 px-5 py-3 text-xs text-slate-600 sm:px-6">
                <span class="font-medium text-slate-500">Kondisi:</span>
                <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-emerald-600"></i>Baik</span>
                <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-yellow-500"></i>Sedang</span>
                <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-orange-500"></i>Rusak ringan</span>
                <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-red-600"></i>Rusak berat</span>
                <span class="inline-flex items-center gap-1.5"><i class="h-2 w-2 rounded-full bg-slate-400"></i>Belum dinilai</span>
            </div>
            <div id="dashboard-map-error" class="hidden border-t border-amber-100 bg-amber-50 px-5 py-3 text-sm text-amber-800" role="status"></div>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Data terkini</p>
                    <h2 class="mt-1 text-lg font-semibold text-slate-950">Laporan terbaru</h2>
                </div>
                <a href="{{ route('admin.damage-reports') }}" class="shrink-0 text-sm font-semibold text-blue-900 hover:underline">Semua laporan <span aria-hidden="true">→</span></a>
            </div>
            <div id="recent-reports" class="mt-4 divide-y divide-slate-100" aria-live="polite">
                <p class="py-8 text-center text-sm text-slate-500">Memuat laporan...</p>
            </div>
        </article>
    </section>
@endsection
