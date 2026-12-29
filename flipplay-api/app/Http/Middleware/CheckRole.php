<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemakaian di route: ->middleware('role:creator') atau 'role:creator,admin'.
 * HARUS dipasang SETELAH auth:api (urutan middleware penting).
 *  - belum login        -> 401 (ditolak auth:api)
 *  - login, role salah  -> 403 (ditolak di sini)
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Forbidden: role Anda tidak memiliki akses ke endpoint ini',
            ], 403);
        }

        return $next($request);
    }
}
