@extends('admin.layout')

@if ($module === 'documents')
    @section('content')
        <div id="module-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
        <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-end">
                <label class="block text-sm font-medium text-slate-700">
                    Pilih pekerjaan penanganan
                    <select id="document-handling-select" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                        <option value="">Memuat daftar pekerjaan...</option>
                    </select>
                </label>
                <button id="document-upload-open" type="button" disabled class="rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950 disabled:cursor-not-allowed disabled:opacity-50">Unggah dokumentasi</button>
            </div>
            <p class="mt-3 text-xs leading-5 text-slate-500">Daftar pekerjaan dan dokumen diambil melalui endpoint penanganan yang tersedia. Foto hanya dapat dibuka oleh pengguna yang terautentikasi.</p>
        </section>
        <section class="mt-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">Galeri dokumentasi</h2>
                <p id="document-count" class="text-sm text-slate-500"></p>
            </div>
            <div id="document-gallery" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center text-sm text-slate-500">Pilih pekerjaan untuk melihat dokumentasinya.</div>
            </div>
        </section>
        <dialog id="document-upload-dialog" class="w-[min(100%-2rem,34rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
            <form id="document-upload-form" class="p-5 sm:p-6" enctype="multipart/form-data">
                <div class="flex items-start justify-between gap-4">
                    <div><h2 class="text-lg font-semibold text-slate-950">Unggah dokumentasi</h2><p class="mt-1 text-sm text-slate-500">Foto JPG, PNG, atau WebP, maksimal 10 MB.</p></div>
                    <button type="button" data-close-dialog="document-upload-dialog" class="rounded-md p-1 text-slate-500 hover:bg-slate-100" aria-label="Tutup">✕</button>
                </div>
                <div id="document-upload-error" class="mt-4 hidden rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800" role="alert"></div>
                <div class="mt-5 space-y-4">
                    <label class="block text-sm font-medium text-slate-700">Kategori
                        <select name="category" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><option value="before">Sebelum</option><option value="progress">Progres</option><option value="result">Hasil</option></select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Foto
                        <input name="file" type="file" accept="image/jpeg,image/png,image/webp" required class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-sm">
                    </label>
                    <label class="block text-sm font-medium text-slate-700">Deskripsi
                        <textarea name="caption" rows="3" maxlength="5000" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Keterangan singkat (opsional)"></textarea>
                    </label>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" data-close-dialog="document-upload-dialog" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-lg bg-[#0b1f3a] px-4 py-2 text-sm font-medium text-white hover:bg-blue-950">Simpan dokumentasi</button>
                </div>
            </form>
        </dialog>
    @endsection
@else
    @section('page-actions')
        @if ($module === 'petugas')
            <a href="{{ route('admin.petugas.monitoring') }}" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Monitoring aktivitas</a>
        @endif
        @if (in_array($module, ['petugas', 'reports', 'assignments', 'handlings'], true))
            <button id="module-create" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                {{ $module === 'petugas' ? 'Tambah Petugas' : ($module === 'reports' ? 'Catat Laporan' : ($module === 'assignments' ? 'Buat Penugasan' : 'Tambah Penanganan')) }}
            </button>
        @endif
    @endsection
    @section('content')
        <div id="module-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="grid gap-3 border-b border-slate-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <label class="text-xs font-medium text-slate-700">Pencarian
                    <input id="module-search" type="search" placeholder="{{ $module === 'petugas' ? 'Nama, username, email, atau telepon' : 'Cari di halaman ini...' }}" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                </label>
                <label id="status-filter-wrap" class="text-xs font-medium text-slate-700">Status
                    <select id="module-status-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-900/10">
                        <option value="">Semua status</option>
                    </select>
                </label>
                <label id="verification-filter-wrap" class="hidden text-xs font-medium text-slate-700">Status verifikasi
                    <select id="module-verification-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">Semua verifikasi</option><option value="pending">Menunggu</option><option value="verified">Terverifikasi</option><option value="rejected">Ditolak</option>
                    </select>
                </label>
                <label id="damage-type-filter-wrap" class="hidden text-xs font-medium text-slate-700">Jenis kerusakan
                    <select id="module-damage-type-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"><option value="">Semua jenis</option></select>
                </label>
                <label id="severity-filter-wrap" class="hidden text-xs font-medium text-slate-700">Severity
                    <select id="module-severity-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"><option value="">Semua severity</option></select>
                </label>
                <label id="condition-filter-wrap" class="hidden text-xs font-medium text-slate-700">Kondisi jalan
                    <select id="module-condition-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">Semua kondisi</option><option value="baik">Baik</option><option value="sedang">Sedang</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option>
                    </select>
                </label>
                <label id="surveyor-filter-wrap" class="hidden text-xs font-medium text-slate-700">Petugas surveyor
                    <select id="module-surveyor-filter" class="mt-1.5 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm"><option value="">Semua petugas</option></select>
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
        @if ($module === 'petugas')
            <p class="mt-3 text-xs text-slate-500">Pencarian nama, username, email, dan telepon serta filter status diterapkan di server dan mengikuti pagination.</p>
        @else
            <p class="mt-3 text-xs text-slate-500">Pencarian tambahan diterapkan pada data halaman yang sedang dibuka; daftar mengikuti pagination API.</p>
        @endif
        <dialog id="module-form-dialog" class="w-[min(100%-2rem,42rem)] rounded-xl border border-slate-200 bg-white p-0 shadow-xl">
            <form id="module-form" class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div><h2 id="module-form-title" class="text-lg font-semibold text-slate-950"></h2><p class="mt-1 text-sm text-slate-500">Lengkapi field yang diperlukan, lalu simpan perubahan.</p></div>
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
                    <h2 class="text-lg font-semibold text-slate-950">Ubah password Petugas</h2>
                    <p class="mt-1 text-sm text-slate-500">Password harus minimal 8 karakter. Sesi Mobile saat ini akan dicabut.</p>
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
@endif
