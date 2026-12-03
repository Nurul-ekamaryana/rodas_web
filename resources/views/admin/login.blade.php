<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - RODAS PUPR</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f4f6f9] min-h-screen flex flex-col">
    <!-- Top Accent Bar (Biru Tua & Kuning/Emas) -->
    <div class="w-full h-1.5 flex">
        <div class="w-3/4 bg-[#081d38]"></div>
        <div class="w-1/4 bg-[#eab308]"></div>
    </div>

    <!-- Main Container -->
    <main class="flex-1 flex flex-col items-center justify-center px-4 py-10">
        <!-- Header / Brand -->
        <div class="mb-6 text-center max-w-md">
            <img
                src="{{ asset('assets/identity/logo_pupr2.png') }}"
                alt="Logo RODAS PUPR"
                class="mx-auto mb-3 h-20 w-auto object-contain"
            >

            <p class="text-[10px] font-semibold tracking-wider uppercase text-slate-500 mb-1">
                KEMENTERIAN PEKERJAAN UMUM DAN PERUMAHAN RAKYAT
            </p>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">
                Sistem Deteksi Jalan Rusak
            </h1>
        </div>

        <!-- Login Card -->
        <div class="w-full max-w-[380px] bg-white rounded-xl border border-slate-200/90 shadow-sm p-6">
            <!-- Card Header -->
            <div class="flex items-center justify-between pb-3.5 mb-5 border-b border-slate-100">
                <div class="flex items-center gap-2 text-slate-800 font-semibold text-sm">
                    <svg class="w-4 h-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path>
                        <polyline points="10 17 15 12 10 7"></polyline>
                        <line x1="15" y1="12" x2="3" y2="12"></line>
                    </svg>
                    <span>Portal Masuk</span>
                </div>

                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#081d38] text-white text-[11px] font-medium">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#eab308]"></span>
                    Admin Web PUPR
                </span>
            </div>

            @if ($errors->any())
                <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
                @csrf

                <!-- Username -->
                <div>
                    <label for="username" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Username
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input
                            id="username"
                            type="text"
                            name="username"
                            value="{{ old('username') }}"
                            required
                            autofocus
                            placeholder="Masukkan username atau NIP"
                            class="w-full pl-9 pr-3.5 py-2 text-xs text-slate-800 placeholder-slate-400 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#081d38]/20 focus:border-[#081d38] transition"
                        >
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Password
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            placeholder="Masukkan kata sandi"
                            class="w-full pl-9 pr-9 py-2 text-xs text-slate-800 placeholder-slate-400 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#081d38]/20 focus:border-[#081d38] transition"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            aria-label="Tampilkan atau sembunyikan kata sandi"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition"
                        >
                            <svg id="eyeIcon" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Remember & Forgot Password -->
                <div class="flex items-center justify-between pt-0.5 text-[11px]">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            name="remember"
                            class="w-3.5 h-3.5 rounded border-slate-300 text-[#081d38] focus:ring-[#081d38]"
                        >
                        <span>Ingat sesi perangkat ini</span>
                    </label>

                    <span class="font-medium text-slate-500">Hubungi administrator untuk reset sandi</span>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    class="w-full py-2.5 px-4 bg-[#081d38] hover:bg-[#0e2d54] text-white text-xs font-semibold rounded-lg flex items-center justify-center gap-2 transition shadow-sm"
                >
                    <span>Masuk</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </form>

            <!-- Pemisah & Tombol Google SSO -->
            <div class="my-4 flex items-center gap-3">
                <div class="h-px flex-1 bg-slate-200"></div>
                <span class="text-[10px] font-medium uppercase tracking-wider text-slate-400">atau</span>
                <div class="h-px flex-1 bg-slate-200"></div>
            </div>

            <a
                href="{{ route('google.login') }}"
                class="w-full py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-lg flex items-center justify-center gap-2.5 transition shadow-2xs"
            >
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.5-1.14 2.77-2.4 3.62v3.01h3.88c2.27-2.09 3.54-5.17 3.54-8.87z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.01c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.26v3.11C3.23 21.31 7.31 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 17.28c-.24-.72-.38-1.49-.38-2.28s.14-1.56.38-2.28V9.61H1.26C.46 11.2 0 13.04 0 15s.46 3.8 1.26 5.39l4.02-3.11z"/>
                    <path fill="#EA4335" d="M12 5.96c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 2.38 15.24 1.2 12 1.2 7.31 1.2 3.23 3.89 1.26 7.81l4.02 3.11c.95-2.85 3.6-4.96 6.72-4.96z"/>
                </svg>
                <span>Masuk dengan Google (SSO)</span>
            </a>
        </div>

        <!-- Footer -->
        <p class="mt-5 text-[10px] text-slate-400 text-center">
            Direktorat Jenderal Bina Marga · Kementerian PUPR Republik Indonesia
        </p>
    </main>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>