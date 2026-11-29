<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - RODAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
            <div class="mx-auto mb-3 w-12 h-12 rounded-xl bg-[#081d38] flex items-center justify-center shadow-sm">
                <!-- Ikon Peringatan Jalan Rusak -->
                <svg class="w-7 h-7 text-[#eab308]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>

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

                    <a href="#" class="font-medium text-slate-700 hover:text-[#081d38] hover:underline">
                        Lupa kata sandi?
                    </a>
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