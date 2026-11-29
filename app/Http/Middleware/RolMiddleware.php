<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RolMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = Auth::user();

        if (! $user || (! in_array($user->rol_id, $roles) && ! in_array($user->rol?->nombre, $roles, true))) {
            abort(403, 'Acceso denegado: No tienes permisos para esta ruta.');
        }

        return $next($request);
    }
}
