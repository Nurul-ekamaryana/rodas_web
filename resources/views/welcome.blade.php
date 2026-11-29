<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RODAS - Sistem Deteksi & Pemantauan Kerusakan Jalan | Dinas PUPR Kabupaten Subang</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Leaflet CSS untuk Peta Interaktif -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .leaflet-container {
            font-family: inherit;
            z-index: 1;
        }
    </style>
</head>
<body class="bg-[#f8fafc] text-slate-800 antialiased">

    <!-- Top Accent Bar (Biru Tua & Emas) -->
    <div class="w-full h-1 flex fixed top-0 left-0 z-50">
        <div class="w-3/4 bg-[#081d38]"></div>
        <div class="w-1/4 bg-[#eab308]"></div>
    </div>

    <!-- Navbar -->
    <header class="sticky top-1 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <!-- Brand Logo -->
            <a href="#" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-[#081d38] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5 text-[#eab308]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>
                <div class="leading-tight">
                    <div class="font-bold text-sm text-[#081d38] tracking-tight">RODAS</div>
                    <div class="text-[11px] text-slate-500">Dinas PUPR Kabupaten Subang</div>
                </div>
            </a>

            <!-- Nav Links -->
            <nav class="hidden md:flex items-center gap-6 text-xs font-medium text-slate-600">
                <a href="#beranda" class="hover:text-[#081d38] transition">Beranda</a>
                <a href="#profil-peran" class="hover:text-[#081d38] transition">Profil Sistem</a>
                <a href="#fitur-teknologi" class="hover:text-[#081d38] transition">Teknologi & AI</a>
                <a href="#alur-kerja" class="hover:text-[#081d38] transition">Alur Kerja</a>
                <a href="#lokasi-kontak" class="hover:text-[#081d38] transition">Lokasi & Kontak</a>
            </nav>

            <!-- Status & Login CTA -->
            <div class="flex items-center gap-2.5">
                <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Sistem Aktif
                </span>
                <a href="{{ route('admin.login') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#081d38] hover:bg-[#0f2e57] text-white text-xs font-semibold transition shadow-sm">
                    <span>Masuk Sistem</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    <main id="beranda" class="max-w-6xl mx-auto px-4 sm:px-6 pt-8 pb-16 space-y-14">

        <!-- HERO SECTION -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <!-- Left Hero Content -->
            <div class="lg:col-span-6 space-y-4">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#eab308]"></span>
                    Portal PUPR Kabupaten Subang · Pemantauan Jalan Terpadu
                </div>

                <h1 class="text-3xl sm:text-4xl font-extrabold text-[#081d38] leading-[1.18] tracking-tight">
                    Deteksi &amp; Pemantauan Kerusakan Jalan Berbasis AI dan GPS
                </h1>

                <p class="text-sm text-slate-600 leading-relaxed">
                    RODAS (Road Optimal Detection AI System) menghubungkan deteksi optik kamera di lapangan, penandaan koordinat GPS otomatis, validasi berjenjang admin, dan tindak lanjut pemeliharaan ruas jalan Kabupaten Subang secara terukur.
                </p>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.login') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#081d38] hover:bg-[#0f2e57] text-white text-xs font-semibold transition shadow-sm">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                            <polyline points="10 17 15 12 10 7"></polyline>
                            <line x1="15" y1="12" x2="3" y2="12"></line>
                        </svg>
                        <span>Masuk ke Sistem</span>
                    </a>

                    <a href="#alur-kerja" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold transition">
                        <svg class="w-4 h-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <span>Lihat Peta &amp; Alur</span>
                    </a>
                </div>
            </div>

            <!-- Right Hero Map Card -->
            <div class="lg:col-span-6">
                <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <!-- Map Top Bar -->
                    <div class="px-4 py-2.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                        <div class="flex items-center gap-1.5 font-medium text-slate-700">
                            <svg class="w-3.5 h-3.5 text-[#081d38]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                                <line x1="8" y1="2" x2="8" y2="18"></line>
                                <line x1="16" y1="6" x2="16" y2="22"></line>
                            </svg>
                            <span>Peta GPS Kerusakan Jalan Subang</span>
                        </div>
                        <div class="flex items-center gap-3 text-[10px] text-slate-600">
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Berat</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Sedang</span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Terpantau</span>
                        </div>
                    </div>

                    <!-- Interactive Map + Floating Info Overlay -->
                    <div class="relative h-64 sm:h-72 w-full bg-slate-100">
                        <div id="heroMap" class="w-full h-full"></div>

                        <!-- Floating Card (Kantor Dinas PUPR Kab. Subang) -->
                        <div class="absolute bottom-3 left-3 z-[400] max-w-[240px] bg-white/95 backdrop-blur rounded-lg border border-slate-200 shadow-md p-3">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[11px] font-bold text-[#081d38] leading-tight">Kantor Dinas PUPR Kab. Subang</span>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-[9px] font-semibold text-slate-600 shrink-0">Posko GPS</span>
                            </div>
                            <p class="text-[10px] font-mono text-slate-500">-6.561500, 107.763400</p>
                            <p class="text-[10px] text-slate-500 truncate mt-0.5">Jl. KS. Tubun No. 18, Karanganyar, Subang</p>
                            <button type="button" onclick="focusSubangCenter()" class="mt-2 w-full py-1.5 px-2.5 rounded bg-[#081d38] hover:bg-[#0f2e57] text-white text-[10px] font-semibold flex items-center justify-center gap-1.5 transition">
                                <svg class="w-3 h-3 text-[#eab308]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <span>Fokus ke Lokasi PUPR</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- KPI / METRICS BAR -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-sm">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-2">
                    <span>Pemantauan Ruas Jalan Aktif</span>
                    <svg class="w-4 h-4 text-[#081d38]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6L6 18"></path>
                        <path d="M8 6h10v10"></path>
                    </svg>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-[#081d38]">142 Ruas</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-sm">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-2">
                    <span>Akurasi Deteksi AI &amp; GPS</span>
                    <svg class="w-4 h-4 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-[#081d38]">96,4%</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-sm">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-2">
                    <span>Sinkronisasi Laporan Real-Time</span>
                    <svg class="w-4 h-4 text-[#081d38]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 4 23 10 17 10"></polyline>
                        <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                    </svg>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-[#081d38]">&lt; 3 Detik</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-sm">
                <div class="flex items-center justify-between text-[11px] text-slate-500 mb-2">
                    <span>Status Verifikasi Terpusat</span>
                    <svg class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="text-xl sm:text-2xl font-extrabold text-emerald-600">24/7 Aktif</div>
            </div>
        </section>

        <!-- PROFIL PENGGUNAAN & PERAN SISTEM -->
        <section id="profil-peran" class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-[#081d38]">Profil Penggunaan &amp; Peran Sistem</h2>
                <p class="text-xs text-slate-500 mt-0.5">Akses terstruktur bagi aparatur teknis Dinas PUPR dan petugas survei lapangan.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Card 1 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm flex items-start gap-4">
                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-[#081d38] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Admin Web PUPR</h3>
                        <p class="text-[11px] text-slate-400 mb-2">Bidang Bina Marga &amp; Pemeliharaan Jalan</p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Mengelola verifikasi laporan masuk, memantau sebaran titik kerusakan dan koordinat GPS, mengatur prioritas penanganan, serta meninjau progres perbaikan lapangan.
                        </p>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm flex items-start gap-4">
                    <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                            <line x1="12" y1="18" x2="12.01" y2="18"></line>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Petugas Lapangan Mobile</h3>
                        <p class="text-[11px] text-slate-400 mb-2">Unit Survei &amp; Inspeksi Ruas Wilayah</p>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Melakukan survei dan deteksi kerusakan jalan langsung di lapangan, merekam foto/deteksi objek, menyertakan koordinat GPS otomatis, dan mengirim laporan status penanganan terkini.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FITUR UTAMA & INTEGRASI TEKNOLOGI -->
        <section id="fitur-teknologi" class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-[#081d38]">Fitur Utama &amp; Integrasi Teknologi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Kemampuan inti RODAS untuk mendukung pengambilan keputusan pemeliharaan jalan yang cepat dan akurat.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Fitur 1 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-[#081d38] text-[#eab308] flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2L2 7l10 5 10-5-10-5z"></path>
                            <path d="M2 17l10 5 10-5"></path>
                            <path d="M2 12l10 5 10-5"></path>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Deteksi Kerusakan Jalan Terstruktur</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Klasifikasi otomatis lubang, retak buaya, dan amblas berdasarkan citra kamera survei di lapangan.
                    </p>
                </div>

                <!-- Fitur 2 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                            <circle cx="12" cy="10" r="3"></circle>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Penandaan Koordinat GPS Akurat</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Setiap temuan tersimpan otomatis beserta titik latitude-longitude dan nama ruas jalan Kabupaten Subang.
                    </p>
                </div>

                <!-- Fitur 3 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                            <line x1="8" y1="2" x2="8" y2="18"></line>
                            <line x1="16" y1="6" x2="16" y2="22"></line>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Peta Sebaran &amp; Klaster Kondisi</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Visualisasi warna tingkat kerusakan (berat, sedang, terpantau) untuk melihat konsentrasi titik prioritas.
                    </p>
                </div>

                <!-- Fitur 4 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"></path>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Verifikasi &amp; Validasi Berjenjang</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Alur persetujuan terstruktur oleh Admin PUPR sebelum penjadwalan perbaikan di tingkat teknis.
                    </p>
                </div>

                <!-- Fitur 5 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Riwayat &amp; Pelacakan Status Perbaikan</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Pantau mutasi status laporan mulai dari menunggu verifikasi, diproses di lapangan, hingga selesai ditangani.
                    </p>
                </div>

                <!-- Fitur 6 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-[#081d38] flex items-center justify-center mb-3">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="23 4 23 10 17 10"></polyline>
                            <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path>
                        </svg>
                    </div>
                    <h3 class="text-xs font-bold text-slate-900 mb-1.5">Sinkronisasi Web &amp; Mobile</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Data survei dari perangkat mobile petugas langsung terdistribusi ke dashboard web secara terpusat.
                    </p>
                </div>
            </div>
        </section>

        <!-- ALUR KERJA PENANGANAN -->
        <section id="alur-kerja" class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-[#081d38]">Alur Kerja Penanganan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Empat tahap terstruktur dari hasil kamera AI di lapangan hingga evaluasi tindak lanjut.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Step 01 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#081d38] mb-3">
                        <span>01. Deteksi &amp; Pengambilan Lokasi GPS</span>
                        <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Petugas merekam kondisi jalan menggunakan kamera dan menyertakan koordinat GPS lokasi.
                    </p>
                </div>

                <!-- Step 02 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#081d38] mb-3">
                        <span>02. Kirim Laporan Lapangan</span>
                        <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="22" y1="2" x2="11" y2="13"></line>
                            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                        </svg>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Data hasil deteksi dan titik lokasi dikirim ke sistem Dinas PUPR untuk ditinjau.
                    </p>
                </div>

                <!-- Step 03 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#081d38] mb-3">
                        <span>03. Verifikasi &amp; Penetapan Prioritas Admin</span>
                        <svg class="w-4 h-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="8" y1="6" x2="21" y2="6"></line>
                            <line x1="8" y1="12" x2="21" y2="12"></line>
                            <line x1="8" y1="18" x2="21" y2="18"></line>
                            <line x1="3" y1="6" x2="3.01" y2="6"></line>
                            <line x1="3" y1="12" x2="3.01" y2="12"></line>
                            <line x1="3" y1="18" x2="3.01" y2="18"></line>
                        </svg>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Admin memvalidasi tingkat kerusakan, lokasi serta alasan dan menetapkan urgensi perbaikan.
                    </p>
                </div>

                <!-- Step 04 -->
                <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-sm">
                    <div class="flex items-center justify-between text-[11px] font-bold text-[#081d38] mb-3">
                        <span>04. Penjadwalan &amp; Penyelesaian Penanganan</span>
                        <svg class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                    </div>
                    <p class="text-xs text-slate-500 leading-relaxed">
                        Tim pemeliharaan mengerjakan perbaikan di titik GPS terkait hingga status dinyatakan selesai.
                    </p>
                </div>
            </div>
        </section>

        <!-- LOKASI & KONTAK LAYANAN TEKNIS -->
        <section id="lokasi-kontak" class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12">
                <!-- Left Map -->
                <div class="lg:col-span-7 relative min-h-[260px] bg-slate-100">
                    <div id="locationMap" class="w-full h-full min-h-[260px]"></div>
                    <button type="button" onclick="openExternalMaps()" class="absolute bottom-3 left-3 z-[400] px-3 py-1.5 rounded-lg bg-white hover:bg-slate-50 border border-slate-200 shadow-sm text-[11px] font-semibold text-slate-700 inline-flex items-center gap-1.5 transition">
                        <svg class="w-3.5 h-3.5 text-[#081d38]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 3 21 3 21 9"></polyline>
                            <polyline points="9 21 3 21 3 15"></polyline>
                            <line x1="21" y1="3" x2="14" y2="10"></line>
                            <line x1="3" y1="21" x2="10" y2="14"></line>
                        </svg>
                        <span>Buka Peta GPS</span>
                    </button>
                </div>

                <!-- Right Contact Info -->
                <div class="lg:col-span-5 p-6 flex flex-col justify-between space-y-5">
                    <div class="space-y-4">
                        <div>
                            <div class="text-[10px] font-bold tracking-wider uppercase text-amber-600 mb-1">
                                LAYANAN &amp; KANTOR TEKNIS
                            </div>
                            <h2 class="text-base font-bold text-[#081d38]">
                                Kantor Dinas PUPR Kabupaten Subang
                            </h2>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#081d38] mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                    <circle cx="12" cy="10" r="3"></circle>
                                </svg>
                                <div>
                                    <div class="font-semibold text-slate-700">Alamat Kantor</div>
                                    <div class="text-slate-500">Jl. KS. Tubun No. 18, Karanganyar, Kec. Subang, Kabupaten Subang, Jawa Barat 41211</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#081d38] mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <div>
                                    <div class="font-semibold text-slate-700">Jam Operasional Layanan Teknis</div>
                                    <div class="text-slate-500">Senin - Jumat, 08:00 - 16:00 WIB</div>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <svg class="w-4 h-4 text-[#081d38] mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                                <div>
                                    <div class="font-semibold text-slate-700">Kontak Koordinasi &amp; Aduan</div>
                                    <div class="text-slate-500">(0260) 411-964 · pupr.subang@subangkab.go.id</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('admin.login') }}" class="w-full py-2.5 px-4 rounded-lg bg-[#081d38] hover:bg-[#0f2e57] text-white text-xs font-semibold flex items-center justify-center gap-2 transition">
                        <span>Masuk Ke Dashboard Petugas</span>
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                </div>
            </div>
        </section>

    </main>

    <!-- FOOTER -->
    <footer class="bg-[#081d38] text-slate-300 pt-10 pb-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 pb-8 border-b border-white/10">
                <!-- Brand Col -->
                <div class="md:col-span-6 space-y-2">
                    <div class="font-bold text-sm text-white tracking-wide">RODAS</div>
                    <div class="text-xs font-medium text-amber-400">Dinas PUPR Kabupaten Subang</div>
                    <p class="text-xs text-slate-400 leading-relaxed max-w-md pt-1">
                        Pusat Sistem Informasi &amp; Deteksi untuk Pemantauan dan Manajemen Penanganan Kerusakan Jalan Daerah.
                    </p>
                </div>

                <!-- Navigation Col -->
                <div class="md:col-span-3 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Navigasi Cepat</div>
                    <ul class="space-y-1.5 text-xs text-slate-300">
                        <li><a href="#beranda" class="hover:text-white transition">Beranda</a></li>
                        <li><a href="#profil-peran" class="hover:text-white transition">Profil Sistem</a></li>
                        <li><a href="#fitur-teknologi" class="hover:text-white transition">Teknologi &amp; AI</a></li>
                        <li><a href="#alur-kerja" class="hover:text-white transition">Alur Kerja</a></li>
                    </ul>
                </div>

                <!-- Instansi Col -->
                <div class="md:col-span-3 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Informasi Instansi</div>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Dinas Pekerjaan Umum dan Penataan Ruang Kabupaten Subang, Jl. KS. Tubun No. 18, Subang, Jawa Barat 41211.
                    </p>
                </div>
            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-slate-400">
                <span>© {{ date('Y') }} RODAS · Dinas PUPR Kabupaten Subang. Hak cipta dilindungi.</span>
                <span>Sistem Deteksi &amp; Pemantauan Kerusakan Jalan Berbasis AI &amp; GPS</span>
            </div>
        </div>
    </footer>

    <!-- Leaflet JS & Map Initialization -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const subangCoords = [-6.5615, 107.7634];

        // 1. Peta Hero
        const heroMap = L.map('heroMap', {
            center: subangCoords,
            zoom: 14,
            zoomControl: false,
            attributionControl: false
        });

        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19
        }).addTo(heroMap);

        // Marker titik kerusakan contoh
        const markers = [
            { coords: [-6.5635, 107.7565], color: '#ef4444', label: 'Kerusakan Berat - Jl. Otto Iskandardinata' },
            { coords: [-6.5602, 107.7610], color: '#f59e0b', label: 'Kerusakan Sedang - Jl. S. Parman' },
            { coords: [-6.5655, 107.7685], color: '#10b981', label: 'Terpantau - Jl. A. Yani' },
            { coords: subangCoords, color: '#eab308', label: 'Kantor Dinas PUPR Kab. Subang' }
        ];

        markers.forEach(m => {
            L.circleMarker(m.coords, {
                radius: 7,
                fillColor: m.color,
                color: '#081d38',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.95
            }).addTo(heroMap).bindPopup(`<strong>${m.label}</strong>`);
        });

        function focusSubangCenter() {
            heroMap.setView(subangCoords, 15, { animate: true });
        }

        // 2. Peta Lokasi Kantor di bagian bawah
        const locationMap = L.map('locationMap', {
            center: subangCoords,
            zoom: 15,
            zoomControl: true,
            attributionControl: false
        });

        L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19
        }).addTo(locationMap);

        L.circleMarker(subangCoords, {
            radius: 9,
            fillColor: '#eab308',
            color: '#081d38',
            weight: 2.5,
            opacity: 1,
            fillOpacity: 1
        }).addTo(locationMap)
          .bindPopup('<strong>Kantor Dinas PUPR Kabupaten Subang</strong><br>Jl. KS. Tubun No. 18, Subang')
          .openPopup();

        function openExternalMaps() {
            window.open(`https://www.google.com/maps/search/?api=1&query=${subangCoords[0]},${subangCoords[1]}`, '_blank');
        }
    </script>
</body>
</html>lar