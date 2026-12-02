<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request checking for one or more permitted roles.
     * Usage: middleware('role:rev,tec,item_admin,user_admin')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'No autenticado.');
            }

            return redirect()->route('login');
        }

        // Si se pasa una lista separada por comas en un solo argumento
        if (count($roles) === 1 && str_contains($roles[0], ',')) {
            $roles = explode(',', $roles[0]);
        }

        // Si el usuario se encuentra inactivo, no puede ejercer roles operativos en el inventario
        if (! $user->activo && ! in_array('registered', $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(403, 'Cuenta inactiva.');
            }

            return redirect()->route('bienvenida');
        }

        // Comprobar si el usuario posee alguno de los roles requeridos
        if ($user->hasRole($roles)) {
            return $next($request);
        }

        $nombresRoles = [
            'rev' => 'Revisor',
            'subtec' => 'SubTécnico',
            'tec' => 'Técnico',
            'asset_admin' => 'Administrador de Activos',
            'item_admin' => 'Administrador de Activos',
            'user_admin' => 'Administrador de Usuarios',
            'app_admin' => 'Administrador de Aplicación',
            'registered' => 'Usuario Registrado',
        ];

        $etiquetas = collect($roles)
            ->map(fn (string $r) => $nombresRoles[trim($r)] ?? trim($r))
            ->unique()
            ->implode(' o ');

        abort(403, "Su usuario no cuenta con permisos de {$etiquetas}, solicite permisos para acceder a esta función.");
    }
}
