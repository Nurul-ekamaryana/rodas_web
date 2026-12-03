<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePetugasRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $roleName = strtolower((string) $user?->role?->nama_jabatan);
        if ($roleName !== 'petugas') {
            return response()->json([
                'status' => false,
                'message' => 'Akses khusus Petugas.',
            ], 403);
        }

        if (!$user->is_active) {
            return response()->json([
                'status' => false,
                'message' => 'Akun Petugas dinonaktifkan. Hubungi Admin untuk bantuan.',
            ], 403);
        }

        return $next($request);
    }
}
