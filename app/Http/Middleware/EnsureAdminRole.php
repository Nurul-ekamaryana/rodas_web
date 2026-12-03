<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $roleName = strtolower((string) $request->user()?->role?->nama_jabatan);
        if ($roleName !== 'admin') {
            return response()->json([
                'status' => false,
                'message' => 'Akses khusus Admin.',
            ], 403);
        }

        return $next($request);
    }
}
