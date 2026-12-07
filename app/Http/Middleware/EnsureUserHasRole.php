<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware otorisasi berbasis role.
 *
 * Dipakai di route: ->middleware('role:creator') atau 'role:creator,user' (salah satu cukup).
 * Selalu dipasang SETELAH auth:api, jadi saat sampai di sini pengguna pasti sudah login.
 *
 * 401 = belum login / token tidak valid (urusan auth:api)
 * 403 = sudah login, tapi role-nya tidak boleh mengakses fitur ini (urusan middleware ini)
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()?->hasRole(...$roles)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur ini hanya untuk role: ' . implode(', ', $roles),
            ], 403);
        }

        return $next($request);
    }
}
