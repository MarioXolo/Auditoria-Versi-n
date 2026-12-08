<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El gerente con puesto «Agenda del Presidente» solo usa la Agenda del Presidente (ver y asignar
 * ahí), su perfil y cerrar sesión. Cualquier otra página lo regresa a su agenda; cualquier otra
 * acción se rechaza.
 */
class RestrictPresidentAgendaUser
{
    private const ALLOWED = ['president.*', 'profile.edit', 'profile.password', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->soloAgendaPresidente() && ! $request->routeIs(...self::ALLOWED)) {
            abort_unless($request->isMethod('GET'), 403, 'Tu puesto solo tiene acceso a la Agenda del Presidente.');

            return redirect()->route('president.index');
        }

        return $next($request);
    }
}
