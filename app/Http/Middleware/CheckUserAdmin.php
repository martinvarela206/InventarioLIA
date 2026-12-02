<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckUserAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->activo || ! $request->user()->isAdmin()) {
            abort(403, 'Su usuario no cuenta con permisos de Administrador de Usuarios, solicite permisos para acceder a esta función.');
        }

        return $next($request);
    }
}
