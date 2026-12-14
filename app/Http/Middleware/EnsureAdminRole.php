<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Melindungi route admin berdasarkan role.
     *
     * - Tamu diarahkan ke login admin (dengan intended URL).
     * - Customer dan admin dengan role yang tidak diizinkan mendapat 403.
     * - Super admin selalu diizinkan.
     * - Tanpa parameter role: semua akun admin (role non-customer) diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('admin.login'));
        }

        $user = $request->user();

        if (! $user->isAdmin()) {
            abort(403);
        }

        if ($roles !== [] && ! $user->hasAccessToAdminArea($roles)) {
            abort(403);
        }

        return $next($request);
    }
}
