<?php

namespace App\Http\Controllers;

use App\Support\RutaElectoral;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Ruta de la candidatura a la Presidencia Municipal (PEL 2026-2027): calendario con las actividades
 * en sus fechas (pedido del cliente, 30 dic: lo demás no). Solo la abren los usuarios
 * con el permiso «Ve la Ruta electoral» (Mario y Juan Mena); los demás reciben 403.
 */
class RutaElectoralController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->veRutaElectoral(), 403, 'No tienes acceso a la Ruta electoral.');

        // Calendario mensual de la ruta (enero a julio de 2027). Abre en el mes actual si cae en la ruta.
        $primero = CarbonImmutable::create(2027, 1, 1);
        $ultimo = CarbonImmutable::create(2027, 7, 1);
        $mes = $this->mes((string) $request->input('mes'), $primero, $ultimo);
        $desde = $mes->startOfMonth();
        $hasta = $mes->endOfMonth();
        $semanas = collect();
        for ($d = $desde->startOfWeek(CarbonInterface::MONDAY); $d->lte($hasta->endOfWeek(CarbonInterface::SUNDAY)); $d = $d->addWeek()) {
            $semanas->push(collect(range(0, 6))->map(fn ($i) => $d->addDays($i)));
        }

        return view('ruta.index', [
            'mes' => $mes,
            'mesAnterior' => $mes->gt($primero) ? $mes->subMonth() : null,
            'mesSiguiente' => $mes->lt($ultimo) ? $mes->addMonth() : null,
            'semanas' => $semanas,
            'marcas' => RutaElectoral::porDia($desde, $hasta),
            'tipos' => RutaElectoral::TIPOS,
        ]);
    }

    private function mes(string $valor, CarbonImmutable $primero, CarbonImmutable $ultimo): CarbonImmutable
    {
        try {
            $mes = preg_match('/^\d{4}-\d{2}$/', $valor)
                ? CarbonImmutable::createFromFormat('!Y-m', $valor)
                : CarbonImmutable::today()->startOfMonth();
        } catch (\Throwable) {
            $mes = CarbonImmutable::today()->startOfMonth();
        }

        return $mes->lt($primero) || $mes->gt($ultimo) ? $primero : $mes;
    }
}
