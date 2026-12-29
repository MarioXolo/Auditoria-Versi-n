<?php

namespace App\Http\Controllers;

use App\Support\RutaElectoral;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ruta de la candidatura a la Presidencia Municipal (PEL 2026-2027). Solo la abren los usuarios
 * con el permiso «Ve la Ruta electoral» (Mario y Juan Mena); los demás reciben 403.
 */
class RutaElectoralController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->veRutaElectoral(), 403, 'No tienes acceso a la Ruta electoral.');

        $hoy = now()->toDateString();
        $fechas = collect(RutaElectoral::fechas())->map(fn ($f) => $f + [
            'rango' => RutaElectoral::rango($f),
            'pasada' => ($f['fin'] ?? $f['inicio']) < $hoy,
        ]);

        return view('ruta.index', [
            'fechas' => $fechas,
            'proxima' => $fechas->first(fn ($f) => ! $f['pasada']),
            'etapas' => RutaElectoral::etapas(),
            'lineasRojas' => RutaElectoral::lineasRojas(),
            'fiscalizacion' => RutaElectoral::fiscalizacion(),
            'verificacion' => RutaElectoral::verificacion(),
            'tipos' => RutaElectoral::TIPOS,
        ]);
    }
}
