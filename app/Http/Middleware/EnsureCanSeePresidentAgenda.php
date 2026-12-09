<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** La Agenda del Presidente no se abre para los puestos sin Cuaderno (Territorial). */
class EnsureCanSeePresidentAgenda
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->puedeVerAgendaPresidente(), 403, 'Tu puesto no tiene acceso a la Agenda del Presidente.');

        return $next($request);
    }
}
