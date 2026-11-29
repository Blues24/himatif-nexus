<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdminRole
{
    /**
     * Handle an incoming request.
     *
     * Without parameters, permits any admin division role (BPH, Infokom, Danus, Manset/Portal).
     * When role arguments are provided, permits BPH plus the specified role(s).
     */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user()?->loadMissing('role');

        if ($user === null || ! $user->isAdmin()) {
            abort(403);
        }

        if ($roles !== [] && ! $user->isBph() && ! $user->hasAnyRole($roles)) {
            abort(403);
        }

        return $next($request);
    }
}
