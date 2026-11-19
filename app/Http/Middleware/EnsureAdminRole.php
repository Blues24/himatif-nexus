<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * Roles permitted to access the `/admin/*` panel: BPH and Infokom.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->guest(route('login'));
        }

        if (! $user->isBph() && ! $user->hasRole('Infokom')) {
            abort(403, 'Akses ditolak. Halaman admin hanya dapat diakses oleh akun pengurus BPH atau Infokom.');
        }

        return $next($request);
    }
}
