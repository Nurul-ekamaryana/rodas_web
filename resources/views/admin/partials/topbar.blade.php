<header class="sticky top-0 z-20 flex h-[68px] items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
    <div class="flex min-w-0 items-center gap-3">
        <button id="sidebar-open" type="button" class="rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:hidden" aria-label="Buka navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <button id="sidebar-collapse" type="button" class="hidden rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50 lg:inline-flex" aria-label="Ciutkan atau lebarkan navigasi">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5h16v14H4zM9 5v14"/></svg>
        </button>
        <p class="hidden truncate text-sm font-medium text-slate-600 sm:block">{{ $pageTitle }}</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="hidden text-right sm:block">
            <p class="max-w-48 truncate text-sm font-semibold text-slate-800">{{ $user->nama ?: $user->username }}</p>
            <p class="text-xs text-slate-500">Administrator</p>
        </div>
        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-900">
            {{ mb_strtoupper(mb_substr($user->nama ?: $user->username, 0, 1)) }}
        </div>
        <details class="relative">
            <summary class="list-none cursor-pointer rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-50" aria-label="Menu akun">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m7 10 5 5 5-5"/></svg>
            </summary>
            <div class="absolute right-0 mt-2 w-48 rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg">
                <a href="{{ route('admin.profile') }}" class="block rounded-md px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">Profil Admin</a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm text-red-700 hover:bg-red-50">Keluar</button>
                </form>
            </div>
        </details>
    </div>
</header>
