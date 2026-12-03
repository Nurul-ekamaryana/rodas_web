<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Akun - RODAS PUPR</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f4f6f9] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <h1 class="text-lg font-bold text-slate-900">Lengkapi Username & Password</h1>
        <p class="text-xs text-slate-500 mt-1">
            Akun Google <span class="font-semibold text-slate-700">{{ $user->email }}</span> sudah terhubung.
            Isi username & password agar bisa login secara manual selain lewat Google SSO.
        </p>

        @if ($errors->any())
            <div class="mt-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('account.setup.save') }}" class="mt-4 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                <input type="text" name="username" value="{{ old('username', $user->username) }}" required
                       placeholder="Contoh: nurul_admin"
                       class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-[#081d38]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru</label>
                <input type="password" name="password" required
                       placeholder="Minimal 6 karakter"
                       class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-[#081d38]">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" required
                       placeholder="Ulangi password baru"
                       class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:border-[#081d38]">
            </div>

            <div class="flex items-center gap-3 pt-1">
                <button type="submit"
                        class="flex-1 py-2.5 px-4 bg-[#081d38] hover:bg-[#0e2d54] text-white text-xs font-semibold rounded-lg transition">
                    Simpan & Masuk Dashboard
                </button>
                <a href="{{ route('admin.dashboard') }}"
                   class="py-2.5 px-3 text-xs font-medium text-slate-600 hover:text-slate-900">
                    Nanti saja
                </a>
            </div>
        </form>
    </div>
</body>
</html>