@extends('admin.layout')

@section('page-actions')
    @if (in_array($module, ['petugas', 'assignments'], true))
        <button id="module-create" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            {{ $module === 'petugas' ? 'Tambah Surveyor' : 'Buat Penugasan' }}
        </button>
    @elseif ($module === 'surveys')
        <a href="{{ route('admin.survey-results.export') }}" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v12m0 0 4-4m-4 4-4-4"/><path d="M5 17v3h14v-3"/></svg>
            Ekspor Excel (CSV)
        </a>
    @endif
@endsection

@section('content')
    <div id="module-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="text-xs font-medium text-slate-700">Pencarian
                <input id="module-search" type="search" placeholder="{{ $module === 'petugas' ? 'Nama, username, email, atau telepon' : 'Cari di halaman ini...' }}" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
            </label>
            <label id="status-filter-wrap" class="hidden text-xs font-medium text-slate-700">Status
                <select id="module-status-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                    <option value="">Semua status</option>
                </select>
            </label>
            <label id="condition-filter-wrap" class="hidden text-xs font-medium text-slate-700">Kondisi jalan
                <select id="module-condition-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kondisi</option><option value="baik">Baik</option><option value="sedang">Sedang</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option>
                </select>
            </label>
            <label id="surveyor-filter-wrap" class="hidden text-xs font-medium text-slate-700">Surveyor
                <select id="module-surveyor-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"><option value="">Semua surveyor</option></select>
            </label>
            <div id="date-filter-wrap" class="hidden text-xs font-medium text-slate-700">Tanggal laporan
                <div class="mt-1.5 flex gap-2">
                    <input id="module-date-from" type="date" aria-label="Dari tanggal" class="min-w-0 w-1/2 rounded-lg border border-slate-300 px-2 py-2.5 text-xs">
                    <input id="module-date-to" type="date" aria-label="Sampai tanggal" class="min-w-0 w-1/2 rounded-lg border border-slate-300 px-2 py-2.5 text-xs">
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead id="module-table-head" class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500"></thead>
                <tbody id="module-table-body" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
        <div id="module-loading" class="px-6 py-10 text-center text-sm text-slate-500">Memuat data…</div>
        <div id="module-empty" class="hidden px-6 py-14 text-center">
            <p class="font-medium text-slate-800">Belum ada data untuk ditampilkan</p>
            <p class="mt-1 text-sm text-slate-500">Coba ubah filter atau periksa kembali data yang tersimpan.</p>
        </div>
        <div class="flex flex-col gap-3 border-t border-slate-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
            <p id="module-pagination-label" class="text-xs text-slate-500">Memuat data...</p>
            <div class="flex gap-2">
                <button id="module-previous" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Sebelumnya</button>
                <button id="module-next" type="button" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-700 disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </section>
    <p class="mt-3 text-xs text-slate-500">
        @if ($module === 'petugas')
            Akun surveyor di sini digunakan sebagai pilihan pada form penugasan.
        @elseif ($module === 'assignments')
            Setiap penugasan wajib memiliki surveyor dan ruas jalan; hasil yang dikirim muncul pada Laporan Hasil Penugasan.
        @else
            File CSV berisi seluruh laporan hasil penugasan dan dapat dibuka di Microsoft Excel.
        @endif
    </p>

    <dialog id="module-form-dialog" class="w-[min(100%-2rem,42rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
        <form id="module-form" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><h2 id="module-form-title" class="text-lg font-semibold text-slate-950"></h2><p class="mt-1 text-sm text-slate-500">Lengkapi field yang diperlukan. Contoh hanya panduan dan tidak diisi otomatis.</p></div>
                <button type="button" data-close-dialog="module-form-dialog" class="rounded-md p-1 text-slate-500 hover:bg-slate-100" aria-label="Tutup">✕</button>
            </div>
            <div id="module-form-error" class="mt-4 hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="alert"></div>
            <div id="module-form-fields" class="mt-5 grid gap-4 sm:grid-cols-2"></div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" data-close-dialog="module-form-dialog" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button id="module-form-submit" type="submit" disabled class="rounded-lg bg-[#0b1f3a] px-4 py-2 text-sm font-medium text-white hover:bg-blue-950 disabled:cursor-not-allowed disabled:opacity-50">Simpan</button>
            </div>
        </form>
    </dialog>

    @if ($module === 'petugas')
        <dialog id="petugas-password-dialog" class="w-[min(100%-2rem,28rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
            <form id="petugas-password-form" class="p-5 sm:p-6">
                <h2 class="text-lg font-semibold text-slate-950">Ubah password Surveyor</h2>
                <p class="mt-1 text-sm text-slate-500">Password minimal 8 karakter, memuat huruf besar-kecil dan angka. Sesi Mobile saat ini akan dicabut.</p>
                <div id="petugas-password-error" class="mt-4 hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="alert"></div>
                <label class="mt-4 block text-sm font-medium text-slate-700">Password baru
                    <input name="password" type="password" minlength="8" required autocomplete="new-password" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </label>
                <label class="mt-4 block text-sm font-medium text-slate-700">Konfirmasi password
                    <input name="password_confirmation" type="password" minlength="8" required autocomplete="new-password" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </label>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" data-close-dialog="petugas-password-dialog" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0b1f3a] px-4 py-2 text-sm font-medium text-white">Perbarui password</button>
                </div>
            </form>
        </dialog>
    @endif

    <dialog id="module-detail-dialog" class="w-[min(100%-2rem,42rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div><h2 id="module-detail-title" class="text-lg font-semibold text-slate-950">Detail</h2><p class="mt-1 text-sm text-slate-500">Informasi dari backend.</p></div>
                <button type="button" data-close-dialog="module-detail-dialog" class="rounded-md p-1 text-slate-500 hover:bg-slate-100" aria-label="Tutup">✕</button>
            </div>
            <div id="module-detail-content" class="mt-5 space-y-3 text-sm"></div>
            <div id="module-detail-actions" class="mt-5 flex flex-wrap justify-end gap-2"></div>
        </div>
    </dialog>
@endsection
