<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - RODAS</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">
    <nav class="bg-indigo-700 text-white px-6 py-4 flex items-center justify-between">
        <div class="font-bold text-lg">RODAS — Dashboard Admin</div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="px-4 py-1.5 bg-indigo-900 hover:bg-indigo-800 rounded-lg text-sm">
                Logout
            </button>
        </form>
    </nav>

    <main class="max-w-3xl mx-auto p-6">
        <div class="bg-white rounded-xl shadow p-6 space-y-2">
            <span class="inline-block px-3 py-1 text-xs font-semibold bg-indigo-100 text-indigo-700 rounded-full">
                JABATAN: {{ strtoupper($user->role->nama_jabatan ?? 'ADMIN') }}
            </span>
            <h2 class="text-xl font-bold text-slate-800">Selamat datang, {{ $user->nama }}</h2>
            <p class="text-sm text-slate-600">Username: <strong>{{ $user->username }}</strong></p>
            <p class="text-sm text-slate-600">No. Telepon: <strong>{{ $user->notlp }}</strong></p>
            <p class="text-sm text-slate-600">Alamat: <strong>{{ $user->alamat }}</strong></p>
        </div>
    </main>
</body>
</html>