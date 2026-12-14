<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Melindungi seluruh area admin: hanya super_admin yang boleh masuk.
     *
     * - Tamu diarahkan ke login admin (dengan intended URL).
     * - Customer dan role lain manapun mendapat 403.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('admin.login'));
        }

        if (! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}
