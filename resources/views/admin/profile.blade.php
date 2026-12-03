@extends('admin.layout')

@section('content')
    <div id="profile-error" class="mb-4 hidden rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"></div>
    <section class="max-w-3xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="text-base font-semibold text-slate-900">Informasi akun</h2>
            <p class="mt-1 text-sm text-slate-500">Data profil dimuat dari endpoint akun yang sedang terautentikasi.</p>
        </div>
        <div id="profile-content" class="grid gap-x-8 gap-y-5 px-5 py-6 sm:grid-cols-2 sm:px-6">
            <p class="text-sm text-slate-500">Memuat profil…</p>
        </div>
        <div class="border-t border-amber-200 bg-amber-50 px-5 py-4 sm:px-6">
            <p class="text-sm font-medium text-amber-900">Pengubahan profil belum tersedia</p>
            <p class="mt-1 text-sm leading-5 text-amber-800">Backend saat ini menyediakan endpoint baca profil, tetapi belum menyediakan endpoint untuk memperbarui informasi atau kata sandi. Form perubahan tidak ditampilkan agar perubahan tidak berpura-pura tersimpan.</p>
        </div>
    </section>
@endsection
