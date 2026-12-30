<?php

namespace App\Http\Controllers;

use App\Support\RutaElectoral;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ruta de la candidatura a la Presidencia Municipal (PEL 2026-2027), con el estilo del PDF:
 * «La ruta en una sola vista» y «Mes por mes». Solo las actividades en sus fechas (pedido del
 * cliente, 30 dic). Solo la abren los usuarios con el permiso «Ve la Ruta electoral» (Mario y
 * Juan Mena); los demás reciben 403.
 */
class RutaElectoralController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->veRutaElectoral(), 403, 'No tienes acceso a la Ruta electoral.');

        return view('ruta.index', [
            'filas' => RutaElectoral::vistaGeneral(),
            'meses' => RutaElectoral::mesesVistaGeneral(),
            'mesPorMes' => RutaElectoral::mesPorMes(),
            'colores' => RutaElectoral::COLORES,
        ]);
    }
}
