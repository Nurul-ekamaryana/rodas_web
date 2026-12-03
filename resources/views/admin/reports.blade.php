@extends('admin.layout')

@section('content')
    <div id="reports-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Periode laporan kerusakan</h2>
                <p class="mt-1 text-sm text-slate-500">Filter ini hanya berlaku pada laporan. Statistik kondisi dan penanganan mengikuti agregat backend terkini.</p>
            </div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <label class="text-xs font-medium text-slate-700">Dari
                    <input id="summary-from" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </label>
                <label class="text-xs font-medium text-slate-700">Sampai
                    <input id="summary-to" type="date" class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </label>
                <button id="summary-apply" type="button" class="self-end rounded-lg bg-[#0b1f3a] px-4 py-2.5 text-sm font-medium text-white hover:bg-blue-950">Terapkan</button>
            </div>
        </div>
    </section>
    <section class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Laporan pada periode</p><p id="summary-report-total" class="mt-2 text-3xl font-semibold text-slate-950">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Menunggu verifikasi</p><p id="summary-report-pending" class="mt-2 text-3xl font-semibold text-amber-700">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Penugasan aktif</p><p id="summary-assignment-active" class="mt-2 text-3xl font-semibold text-blue-900">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Penugasan selesai</p><p id="summary-assignment-completed" class="mt-2 text-3xl font-semibold text-emerald-700">—</p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Survei tercatat</p><p id="summary-surveys-total" class="mt-2 text-3xl font-semibold text-slate-950">—</p><p id="summary-surveys-verified" class="mt-1 text-xs text-slate-500"></p></article>
        <article class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-sm text-slate-500">Progres rata-rata penanganan</p><p id="summary-handling-progress" class="mt-2 text-3xl font-semibold text-slate-950">—</p></article>
    </section>
    <section class="mt-5 grid gap-5 xl:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Kondisi ruas terverifikasi</h2>
            <p class="mt-1 text-sm text-slate-500">Rekap agregat saat ini, tanpa status default untuk ruas yang belum dinilai.</p>
            <div id="summary-condition-list" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Status penanganan</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah pekerjaan per status dari agregasi server.</p>
            <div id="summary-handling-list" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Laporan per jenis kerusakan</h2>
            <p class="mt-1 text-sm text-slate-500">Berdasarkan laporan yang cocok dengan periode yang dipilih.</p>
            <div id="summary-damage-types" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Rekap severity laporan</h2>
            <p class="mt-1 text-sm text-slate-500">Nilai severity tetap mengikuti teks sumber laporan.</p>
            <div id="summary-severity-list" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Status penugasan</h2>
            <p class="mt-1 text-sm text-slate-500">Rekap seluruh status tugas dari daftar penugasan aktual.</p>
            <div id="summary-assignment-status" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">Aktivitas survei petugas</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah survei yang dikirim per akun petugas.</p>
            <div id="summary-surveyor-activity" class="mt-5 space-y-3"><p class="text-sm text-slate-500">Memuat data…</p></div>
        </article>
    </section>
    <p class="mt-4 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">Ekspor PDF/Excel belum tersedia karena backend saat ini tidak menyediakan endpoint ekspor.</p>
@endsection
