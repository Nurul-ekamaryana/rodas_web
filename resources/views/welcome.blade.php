<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="RODAS PUPR Kabupaten Subang, sistem informasi untuk pemantauan ruas jalan, laporan kerusakan, survei lapangan, dan tindak lanjut penanganan.">
    <meta name="theme-color" content="#0b1f3a">
    <title>RODAS PUPR | Pemantauan Jalan Kabupaten Subang</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="h-1 bg-gradient-to-r from-[#0b1f3a] via-[#0b1f3a] to-amber-400"></div>
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-[4.5rem] max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="#beranda" class="shrink-0 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-800" aria-label="RODAS PUPR, kembali ke beranda">
                <img src="{{ asset('assets/identity/logo_pupr2.png') }}" alt="Logo resmi RODAS PUPR" class="h-10 w-auto max-w-[190px] object-contain">
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-7 text-sm font-medium text-slate-600 lg:flex">
                <a href="#ringkasan" class="transition hover:text-blue-900">Ringkasan data</a>
                <a href="#jaringan" class="transition hover:text-blue-900">Jaringan jalan</a>
                <a href="#fungsi" class="transition hover:text-blue-900">Fungsi sistem</a>
                <a href="#alur" class="transition hover:text-blue-900">Alur kerja</a>
            </nav>

            <div class="flex items-center gap-2">
                <details class="relative lg:hidden">
                    <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Menu</summary>
                    <nav aria-label="Navigasi seluler" class="absolute right-0 top-12 z-40 w-48 rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                        <a href="#ringkasan" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Ringkasan data</a>
                        <a href="#jaringan" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Jaringan jalan</a>
                        <a href="#fungsi" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Fungsi sistem</a>
                        <a href="#alur" class="block rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Alur kerja</a>
                    </nav>
                </details>
                <a href="{{ route('admin.login') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#0b1f3a] px-3.5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-950 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 sm:px-4">
                    <span>Masuk</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/></svg>
                </a>
            </div>
        </div>
    </header>

    <main id="beranda">
        <section class="relative overflow-hidden bg-white">
            <div class="pointer-events-none absolute -right-36 -top-40 h-[28rem] w-[28rem] rounded-full border-[70px] border-blue-50/80"></div>
            <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:px-8 lg:py-24">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-xs font-semibold tracking-wide text-blue-900">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        SISTEM INFORMASI JALAN · KABUPATEN SUBANG
                    </div>
                    <h1 class="mt-5 max-w-2xl text-4xl font-semibold leading-tight tracking-tight text-[#0b1f3a] sm:text-5xl">
                        Data jalan yang membantu penanganan lebih terarah.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600">
                        RODAS menghubungkan inventaris ruas, laporan kerusakan, survei Petugas, verifikasi, dan pemantauan penanganan dalam satu sistem.
                    </p>
                    <div class="mt-7 flex flex-wrap gap-3">
                        <a href="{{ route('admin.login') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0b1f3a] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-950">
                            Masuk ke Web Admin
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>
                        </a>
                        <a href="#jaringan" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                            Lihat jaringan jalan
                        </a>
                    </div>
                    <div class="mt-8 flex items-center gap-3 border-t border-slate-100 pt-5">
                        <img src="{{ asset('assets/identity/logo_pupr1.jpg') }}" alt="Lambang resmi Kabupaten Subang" class="h-12 w-auto object-contain">
                        <p class="max-w-md text-xs leading-5 text-slate-500">Informasi ringkas di halaman ini dihitung dari data operasional RODAS yang tersimpan.</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-500">Ringkasan inventaris</p>
                            <h2 class="mt-2 text-xl font-semibold text-[#0b1f3a]">Jaringan jalan terdata</h2>
                        </div>
                        <span class="rounded-xl bg-white p-3 text-blue-900 shadow-sm" aria-hidden="true">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m5 3 4 2 6-2 4 2v16l-4-2-6 2-4-2V3Z"/><path d="M9 5v16M15 3v16"/></svg>
                        </span>
                    </div>
                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-medium text-slate-500">Ruas terdaftar</p>
                            <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($summary['road_count'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-500">dari basis data ruas</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-medium text-slate-500">Panjang terdata</p>
                            <p class="mt-2 text-3xl font-semibold tracking-tight text-slate-950">{{ number_format($summary['road_length_km'], 2, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-500">kilometer</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-medium text-slate-500">Ruas dengan survei valid</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-emerald-800">{{ number_format($summary['assessed_road_count'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-500">hasil survei terverifikasi</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs font-medium text-slate-500">Belum dinilai</p>
                            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-700">{{ number_format($summary['unassessed_road_count'], 0, ',', '.') }}</p>
                            <p class="mt-1 text-xs text-slate-500">belum ada survei valid</p>
                        </div>
                    </div>
                    <p class="mt-4 text-xs leading-5 text-slate-500">Angka diperbarui setiap kali halaman dimuat dan tidak menggunakan data simulasi.</p>
                </div>
            </div>
        </section>

        <section id="ringkasan" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-800">Data operasional</p>
                    <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#0b1f3a]">Ringkasan aktivitas sistem</h2>
                </div>
                <p class="text-sm text-slate-500">Rekap jumlah dari status yang tercatat di database.</p>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Laporan kerusakan</p>
                    <p class="mt-3 text-3xl font-semibold text-slate-950">{{ number_format($summary['report_count'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">total laporan tersimpan</p>
                </article>
                <article class="rounded-xl border border-amber-200 bg-amber-50/60 p-5 shadow-sm">
                    <p class="text-sm font-medium text-amber-900">Menunggu verifikasi</p>
                    <p class="mt-3 text-3xl font-semibold text-amber-950">{{ number_format($summary['pending_report_count'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-amber-800">laporan berstatus pending</p>
                </article>
                <article class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-5 shadow-sm">
                    <p class="text-sm font-medium text-emerald-900">Terverifikasi</p>
                    <p class="mt-3 text-3xl font-semibold text-emerald-950">{{ number_format($summary['verified_report_count'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-emerald-800">laporan berstatus verified</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">Penugasan aktif</p>
                    <p class="mt-3 text-3xl font-semibold text-slate-950">{{ number_format($summary['active_assignment_count'], 0, ',', '.') }}</p>
                    <p class="mt-2 text-xs text-slate-500">ditugaskan atau sedang berjalan</p>
                </article>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-5 py-4">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Penanganan jalan berlangsung</p>
                    <p class="mt-1 text-xs text-slate-500">Jumlah pekerjaan dengan status in progress.</p>
                </div>
                <p class="text-2xl font-semibold text-blue-900">{{ number_format($summary['active_handling_count'], 0, ',', '.') }}</p>
            </div>
        </section>

        <section id="jaringan" class="scroll-mt-24 border-y border-slate-200 bg-white py-12 sm:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-800">Peta wilayah</p>
                        <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#0b1f3a]">Jaringan jalan Kabupaten Subang</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Peta menampilkan geometri jaringan jalan dari GeoJSON yang tersedia pada sistem. Arahkan kursor ke ruas untuk melihat identitas ruas.</p>
                    </div>
                    <div class="rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-950">
                        <span id="landing-geojson-count" class="font-semibold">Memuat…</span> ruas pada data peta
                    </div>
                </div>

                <div class="relative mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100 shadow-sm">
                    <div id="landing-road-map" data-geojson-url="{{ asset('data/jaringan-jalan-subang.geojson') }}" class="h-[340px] w-full sm:h-[440px]" role="application" aria-label="Peta jaringan jalan Kabupaten Subang"></div>
                    <div class="pointer-events-none absolute left-3 top-3 z-[400] rounded-lg border border-slate-200 bg-white/95 px-3 py-2 text-xs font-medium text-slate-700 shadow-sm">Jaringan jalan · OpenStreetMap</div>
                </div>
                <p id="landing-map-error" class="mt-3 hidden rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status"></p>
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                    <span>Data peta ditampilkan sebagai jaringan ruas, bukan pelacakan Petugas secara real-time.</span>
                    <a href="{{ route('admin.login') }}" class="font-semibold text-blue-900 hover:underline">Masuk untuk mengelola data →</a>
                </div>
            </div>
        </section>

        <section id="fungsi" class="mx-auto max-w-7xl scroll-mt-24 px-4 py-12 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-800">Modul sistem</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-[#0b1f3a]">Satu alur dari survei hingga penanganan</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">RODAS menyatukan fungsi administrasi Web dan pekerjaan lapangan Petugas pada backend yang sama.</p>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-900" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21V5.5Z"/><path d="M4 18.5A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 11h6"/></svg>
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Inventaris dan peta ruas</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Jaringan jalan, laporan, dan hasil survei dapat ditinjau melalui halaman peta dan modul administrasi.</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-amber-50 text-amber-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 3h8l4 4v14H4V3h4Z"/><path d="M8 3v5h8V3M8 13h8M8 17h5"/></svg>
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Laporan dan verifikasi</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Laporan kerusakan dan hasil survei lapangan disimpan, diperiksa, lalu diberi status verifikasi.</p>
                </article>
                <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-800" aria-hidden="true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="m7 14 4-4 3 3 6-7"/><path d="M16 6h4v4"/></svg>
                    </span>
                    <h3 class="mt-4 text-base font-semibold text-slate-900">Penugasan dan penanganan</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Admin membuat penugasan dan memantau progres pekerjaan beserta dokumentasi yang diunggah.</p>
                </article>
            </div>
        </section>

        <section id="alur" class="scroll-mt-24 bg-[#0b1f3a] py-12 text-white sm:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-200">Alur penggunaan</p>
                        <h2 class="mt-2 text-2xl font-semibold tracking-tight">Dari lapangan ke tindak lanjut</h2>
                    </div>
                    <a href="{{ route('admin.login') }}" class="inline-flex items-center justify-center rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-[#0b1f3a] transition hover:bg-blue-50">Masuk ke sistem</a>
                </div>
                <ol class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <li class="rounded-xl border border-white/15 bg-white/[0.06] p-5">
                        <span class="text-xs font-semibold text-amber-300">01 · PENUGASAN</span>
                        <h3 class="mt-3 font-semibold">Admin menyiapkan tugas</h3>
                        <p class="mt-2 text-sm leading-6 text-blue-100/75">Petugas dan instruksi kerja dikelola melalui Web Admin.</p>
                    </li>
                    <li class="rounded-xl border border-white/15 bg-white/[0.06] p-5">
                        <span class="text-xs font-semibold text-amber-300">02 · SURVEI</span>
                        <h3 class="mt-3 font-semibold">Petugas mengirim temuan</h3>
                        <p class="mt-2 text-sm leading-6 text-blue-100/75">Aplikasi Petugas mengirim hasil survei, foto, serta koordinat yang direkam.</p>
                    </li>
                    <li class="rounded-xl border border-white/15 bg-white/[0.06] p-5">
                        <span class="text-xs font-semibold text-amber-300">03 · VERIFIKASI</span>
                        <h3 class="mt-3 font-semibold">Admin meninjau data</h3>
                        <p class="mt-2 text-sm leading-6 text-blue-100/75">Laporan dan hasil survei diperiksa sebelum menjadi dasar tindak lanjut.</p>
                    </li>
                    <li class="rounded-xl border border-white/15 bg-white/[0.06] p-5">
                        <span class="text-xs font-semibold text-amber-300">04 · PENANGANAN</span>
                        <h3 class="mt-3 font-semibold">Progres dipantau</h3>
                        <p class="mt-2 text-sm leading-6 text-blue-100/75">Status pekerjaan dan dokumentasi penanganan dikelola pada modul tersendiri.</p>
                    </li>
                </ol>
            </div>
        </section>
    </main>

    <footer class="bg-slate-950 text-slate-300">
        <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <img src="{{ asset('assets/identity/logo_pupr2.png') }}" alt="Logo RODAS PUPR" class="h-9 w-auto max-w-[160px] object-contain">
                <p class="text-xs leading-5 text-slate-400">Sistem informasi pemantauan jalan<br>Pemerintah Kabupaten Subang</p>
            </div>
            <p class="text-xs text-slate-500">© {{ date('Y') }} RODAS PUPR · Kabupaten Subang</p>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
</body>
</html>
