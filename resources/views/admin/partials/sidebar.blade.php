@php
    $navigation = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'grid'],
        ['key' => 'road-map', 'label' => 'Peta Kondisi Jalan', 'route' => 'admin.road-map', 'icon' => 'map'],
        ['key' => 'petugas', 'label' => 'Data Petugas', 'route' => 'admin.petugas', 'icon' => 'users'],
        ['key' => 'petugas-monitoring', 'label' => 'Monitoring Petugas', 'route' => 'admin.petugas.monitoring', 'icon' => 'activity'],
        ['key' => 'damage-reports', 'label' => 'Laporan Kerusakan', 'route' => 'admin.damage-reports', 'icon' => 'report'],
        ['key' => 'verifications', 'label' => 'Verifikasi Laporan', 'route' => 'admin.verifications', 'icon' => 'check'],
        ['key' => 'assignments', 'label' => 'Penugasan Surveyor', 'route' => 'admin.assignments', 'icon' => 'clipboard'],
        ['key' => 'field-surveys', 'label' => 'Hasil Survei', 'route' => 'admin.field-surveys', 'icon' => 'survey'],
        ['key' => 'road-handlings', 'label' => 'Penanganan Jalan', 'route' => 'admin.road-handlings', 'icon' => 'road'],
        ['key' => 'handling-documents', 'label' => 'Dokumentasi', 'route' => 'admin.handling-documents', 'icon' => 'image'],
        ['key' => 'reports', 'label' => 'Laporan & Rekapitulasi', 'route' => 'admin.reports', 'icon' => 'chart'],
    ];
@endphp
<aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-[#0b1f3a] text-white transition-all duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
    <div class="flex min-h-[76px] items-center gap-3 border-b border-white/10 px-5">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-white p-1.5">
            <img src="{{ asset('assets/identity/logo_pupr2.png') }}" alt="Logo resmi PUPR" class="max-h-full max-w-full object-contain">
        </div>
        <div class="sidebar-label min-w-0">
            <p class="truncate text-sm font-bold tracking-wide">RODAS PUPR</p>
            <p class="mt-0.5 truncate text-[11px] text-slate-300">Kabupaten Subang</p>
        </div>
        <button id="sidebar-close" type="button" class="ml-auto rounded-md p-2 text-slate-300 hover:bg-white/10 lg:hidden" aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="sidebar-label border-b border-white/10 px-5 py-4">
        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">Akun aktif</p>
        <p class="mt-1 truncate text-sm font-medium">{{ $user->nama ?: $user->username }}</p>
        <p class="truncate text-xs text-slate-300">Administrator Kabupaten</p>
    </div>
    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Navigasi Admin">
        @foreach ($navigation as $item)
            @php($active = $activePage === $item['key'])
            <a href="{{ route($item['route']) }}" @if ($active) aria-current="page" @endif title="{{ $item['label'] }}"
               class="group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition {{ $active ? 'bg-white text-[#0b1f3a] font-semibold shadow-sm' : 'text-slate-200 hover:bg-white/10 hover:text-white' }}">
                <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                    @switch($item['icon'])
                        @case('grid') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg> @break
                        @case('map') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15m6-12v15"/></svg> @break
                        @case('users') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg> @break
                        @case('activity') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg> @break
                        @case('report') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8m-8 4h8"/></svg> @break
                        @case('check') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg> @break
                        @case('clipboard') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="4" y="4" width="16" height="18" rx="2"/><path d="M9 4.5V3h6v1.5M8 10h8m-8 4h8m-8 4h5"/></svg> @break
                        @case('survey') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 20V4m0 16h16M8 16l3-4 3 2 5-7"/><circle cx="19" cy="7" r="1"/></svg> @break
                        @case('road') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m8 3-4 18m12-18 4 18M12 4v3m0 3v4m0 3v3"/></svg> @break
                        @case('image') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg> @break
                        @case('chart') <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/></svg> @break
                    @endswitch
                </span>
                <span class="sidebar-label truncate">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
    <div class="border-t border-white/10 p-3">
        <a href="{{ route('admin.profile') }}" class="mb-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm {{ $activePage === 'profile' ? 'bg-white text-[#0b1f3a] font-semibold' : 'text-slate-200 hover:bg-white/10' }}">
            <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            <span class="sidebar-label">Profil Admin</span>
        </a>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-left text-sm text-slate-200 hover:bg-red-500/15 hover:text-white" title="Keluar">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg>
                <span class="sidebar-label">Keluar</span>
            </button>
        </form>
    </div>
</aside>
