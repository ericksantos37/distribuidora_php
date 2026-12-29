<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso nas rotas: ->middleware('role:admin,employee') */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(UserRole::from(...), $roles);

        abort_unless($request->user()?->hasRole(...$allowed), 403, 'Você não tem permissão para esta ação.');

        return $next($request);
    }
}
