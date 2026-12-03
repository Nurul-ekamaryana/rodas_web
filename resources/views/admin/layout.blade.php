<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} | RODAS PUPR</title>
    @if (in_array($adminPage, ['dashboard', 'road-map'], true))
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased" data-admin-page="{{ $adminPage }}" data-admin-api="{{ url('/api/admin') }}" data-profile-api="{{ url('/api/profile') }}" @if (isset($module)) data-admin-module="{{ $module }}" @endif @if (isset($petugasId)) data-petugas-id="{{ $petugasId }}" @endif>
    @if (in_array($adminPage, ['dashboard', 'road-map'], true))
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @endif
    <div id="sidebar-backdrop" class="fixed inset-0 z-30 hidden bg-slate-950/40 lg:hidden" aria-hidden="true"></div>
    <div class="min-h-screen lg:flex">
        @include('admin.partials.sidebar')
        <div id="admin-main" class="min-w-0 flex-1">
            @include('admin.partials.topbar')
            <main class="mx-auto w-full max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
                <nav aria-label="Breadcrumb" class="mb-4 text-xs text-slate-500">
                    <ol class="flex items-center gap-2">
                        <li><a href="{{ route('admin.dashboard') }}" class="hover:text-blue-900">Admin</a></li>
                        <li aria-hidden="true">/</li>
                        <li class="font-medium text-slate-700">{{ $pageTitle }}</li>
                    </ol>
                </nav>
                <header class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="max-w-3xl">
                        <h1 class="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">{{ $pageTitle }}</h1>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600">{{ $pageDescription }}</p>
                    </div>
                    @yield('page-actions')
                </header>
                @yield('content')
            </main>
            <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500 sm:px-6 lg:px-8">
                RODAS PUPR · Pemerintah Kabupaten Subang
            </footer>
        </div>
    </div>
    <dialog id="admin-confirm-dialog" class="w-[min(100%-2rem,28rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
        <div class="p-5 sm:p-6">
            <h2 id="admin-confirm-title" class="text-lg font-semibold text-slate-950">Konfirmasi tindakan</h2>
            <p id="admin-confirm-message" class="mt-2 text-sm leading-6 text-slate-600"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" data-confirm-cancel class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="button" data-confirm-accept class="rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800">Konfirmasi</button>
            </div>
        </div>
    </dialog>
    <dialog id="admin-note-dialog" class="w-[min(100%-2rem,32rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
        <div class="p-5 sm:p-6">
            <h2 id="admin-note-title" class="text-lg font-semibold text-slate-950">Catatan verifikasi</h2>
            <p id="admin-note-message" class="mt-2 text-sm leading-6 text-slate-600"></p>
            <label class="mt-4 block text-sm font-medium text-slate-700">Catatan
                <textarea id="admin-note-value" rows="4" maxlength="5000" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10"></textarea>
            </label>
            <p id="admin-note-error" class="mt-2 hidden text-sm text-red-700" role="alert"></p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" data-note-cancel class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="button" data-note-accept class="rounded-lg bg-[#0b1f3a] px-4 py-2 text-sm font-medium text-white hover:bg-blue-950">Lanjutkan</button>
            </div>
        </div>
    </dialog>
</body>
</html>
