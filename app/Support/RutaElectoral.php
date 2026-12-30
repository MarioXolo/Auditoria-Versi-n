<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Ruta de la candidatura a la Presidencia Municipal · Proceso Electoral Local 2026-2027 (Querétaro).
 *
 * Fechas copiadas del PDF «Ruta de la candidatura a la Presidencia Municipal PEL 2026-2027»
 * (documento de trabajo, diciembre de 2026), basado en el Calendario del Proceso Electoral Local del IEEQ
 * y, para la fiscalización, en el acuerdo INE/CG570/2026. Solo la ven los usuarios con permiso
 * explícito (users.ve_ruta_electoral), no un rol.
 */
class RutaElectoral
{
    /** Tipos de fecha, con su color en pantalla (como la leyenda del PDF). */
    public const TIPOS = [
        'precampana' => ['label' => 'Precampaña', 'chip' => 'bg-sky-100 text-sky-900'],
        'registro' => ['label' => 'Registro', 'chip' => 'bg-violet-100 text-violet-800'],
        'campana' => ['label' => 'Campaña', 'chip' => 'bg-blue-600 text-white'],
        'retiro' => ['label' => 'Retiro de propaganda', 'chip' => 'bg-amber-100 text-amber-900'],
        'veda' => ['label' => 'Veda', 'chip' => 'bg-slate-700 text-white'],
        'clave' => ['label' => 'Fecha límite / acto clave', 'chip' => 'bg-rose-600 text-white'],
        'fiscalizacion' => ['label' => 'Fiscalización INE', 'chip' => 'bg-emerald-100 text-emerald-900'],
        'autoridad' => ['label' => 'Actividad de autoridad o del partido', 'chip' => 'bg-slate-200 text-slate-800'],
    ];

    /** Colores del PDF: barra de la vista general y relleno de los días en «Mes por mes». */
    public const COLORES = [
        'precampana' => ['barra' => '#1fa2e0', 'dia' => '#cfe0fb', 'texto' => '#0038a7'],
        'registro' => ['barra' => '#1e9e6a', 'dia' => '#1e9e6a', 'texto' => '#ffffff'],
        'campana' => ['barra' => '#0038a7', 'dia' => '#0038a7', 'texto' => '#ffffff'],
        'retiro' => ['barra' => '#f28c28', 'dia' => '#fde3c8', 'texto' => '#9a4d00'],
        'veda' => ['barra' => '#6a6f7a', 'dia' => '#6a6f7a', 'texto' => '#ffffff'],
        'clave' => ['barra' => '#d62839', 'dia' => null, 'texto' => null],
        'fiscalizacion' => ['barra' => '#8e44ad', 'dia' => null, 'texto' => null],
        'autoridad' => ['barra' => '#b8c2d3', 'dia' => null, 'texto' => null],
    ];

    /**
     * Actividades de «La ruta en una sola vista» (página 2 del PDF), con el nombre y la etiqueta
     * de fecha tal como vienen ahí. Pedido del cliente (30 dic): solo estas actividades en sus fechas.
     *
     * @return list<array{clave: string, inicio: string, fin: ?string, titulo: string, tipo: string, etiqueta: string}>
     */
    public static function fechas(): array
    {
        return [
            ['clave' => 'topes', 'inicio' => '2027-01-01', 'fin' => '2027-01-13', 'tipo' => 'autoridad', 'titulo' => 'Topes de gasto (IEEQ)', 'etiqueta' => '1–13 ene'],
            ['clave' => 'precampana', 'inicio' => '2027-01-14', 'fin' => '2027-02-12', 'tipo' => 'precampana', 'titulo' => 'Precampaña', 'etiqueta' => '14 ene – 12 feb'],
            ['clave' => 'retiro-precampana', 'inicio' => '2027-02-13', 'fin' => '2027-02-19', 'tipo' => 'retiro', 'titulo' => 'Retiro propaganda precampaña', 'etiqueta' => '13–19 feb'],
            ['clave' => 'informe-precampana', 'inicio' => '2027-02-15', 'fin' => null, 'tipo' => 'fiscalizacion', 'titulo' => 'Informe de gastos de precampaña', 'etiqueta' => '15 feb'],
            ['clave' => 'separacion', 'inicio' => '2027-03-08', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Separación de servidores públicos', 'etiqueta' => '8 mar'],
            ['clave' => 'plataforma', 'inicio' => '2027-04-06', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Plataforma electoral (partido)', 'etiqueta' => '6 abr'],
            ['clave' => 'registro', 'inicio' => '2027-04-07', 'fin' => '2027-04-11', 'tipo' => 'registro', 'titulo' => 'Registro de planillas', 'etiqueta' => '7–11 abr'],
            ['clave' => 'procedencia', 'inicio' => '2027-04-18', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Procedencia de registros', 'etiqueta' => '18 abr'],
            ['clave' => 'representantes', 'inicio' => '2027-04-16', 'fin' => '2027-05-24', 'tipo' => 'autoridad', 'titulo' => 'Representantes ante casillas (INE)', 'etiqueta' => '16 abr – 24 may'],
            ['clave' => 'campana', 'inicio' => '2027-04-19', 'fin' => '2027-06-02', 'tipo' => 'campana', 'titulo' => 'CAMPAÑA (45 días)', 'etiqueta' => '19 abr – 2 jun'],
            ['clave' => 'informe-campana', 'inicio' => '2027-05-06', 'fin' => null, 'tipo' => 'fiscalizacion', 'titulo' => '1er informe de gastos de campaña', 'etiqueta' => '6 may'],
            ['clave' => 'veda', 'inicio' => '2027-06-03', 'fin' => '2027-06-05', 'tipo' => 'veda', 'titulo' => 'Veda electoral', 'etiqueta' => '3–5 jun'],
            ['clave' => 'jornada', 'inicio' => '2027-06-06', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Jornada electoral', 'etiqueta' => '6 jun'],
            ['clave' => 'computo', 'inicio' => '2027-06-09', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Cómputo municipal', 'etiqueta' => 'desde 9 jun'],
            ['clave' => 'retiro-campana', 'inicio' => '2027-07-06', 'fin' => null, 'tipo' => 'retiro', 'titulo' => 'Retiro de propaganda de campaña', 'etiqueta' => 'hasta 6 jul'],
        ];
    }

    /** Días marcados en rojo en «Mes por mes» (fecha límite o acto clave), con su texto del PDF. @return array<string, string> */
    public static function diasClave(): array
    {
        return [
            '2027-01-13' => 'Topes de gasto',
            '2027-01-14' => 'Inicia precampaña',
            '2027-02-15' => 'Informe precampaña',
            '2027-03-08' => 'Separación del cargo',
            '2027-04-06' => 'Plataforma',
            '2027-04-18' => 'Procedencia registro',
            '2027-05-06' => '1er informe campaña',
            '2027-05-24' => 'Límite representantes casilla',
            '2027-06-06' => 'JORNADA',
            '2027-06-09' => 'Cómputo municipal',
            '2027-07-06' => 'Retiro propaganda',
        ];
    }

    /**
     * Vista general (página 2): posición de cada barra o punto en % de enero a julio de 2027.
     *
     * @return list<array<string, mixed>>
     */
    public static function vistaGeneral(): array
    {
        $inicio = CarbonImmutable::create(2027, 1, 1);
        $total = (int) $inicio->diffInDays(CarbonImmutable::create(2027, 8, 1));

        return array_map(function ($f) use ($inicio, $total) {
            $desde = (int) $inicio->diffInDays(CarbonImmutable::parse($f['inicio']));
            $hasta = (int) $inicio->diffInDays(CarbonImmutable::parse($f['fin'] ?? $f['inicio'])) + 1;

            return $f + [
                'izq' => round($desde / $total * 100, 2),
                'ancho' => $f['fin'] ? round(($hasta - $desde) / $total * 100, 2) : null,
                'fin_pct' => round($hasta / $total * 100, 2),
                'color' => self::COLORES[$f['tipo']]['barra'],
            ];
        }, self::fechas());
    }

    /** Inicio de cada mes en la vista general, en %. @return array<string, float> */
    public static function mesesVistaGeneral(): array
    {
        $inicio = CarbonImmutable::create(2027, 1, 1);
        $total = $inicio->diffInDays(CarbonImmutable::create(2027, 8, 1));
        $nombres = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL'];
        $meses = [];
        foreach ($nombres as $i => $n) {
            $meses[$n] = round($inicio->diffInDays($inicio->addMonths($i)) / $total * 100, 2);
        }

        return $meses;
    }

    /**
     * «Mes por mes» (página 3): semanas de lunes a domingo con el relleno de cada día y los días clave.
     *
     * @return list<array{titulo: string, semanas: list<list<?array{dia: int, relleno: ?string, clave: bool}>>, etiquetas: array<int, string>}>
     */
    public static function mesPorMes(): array
    {
        $nombres = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio'];
        $orden = ['retiro', 'precampana', 'registro', 'campana', 'veda'];   // el último que aplique gana
        $clave = self::diasClave();
        $meses = [];

        for ($m = 1; $m <= 7; $m++) {
            $primero = CarbonImmutable::create(2027, $m, 1);
            $semanas = [];
            $semana = array_fill(0, $primero->dayOfWeekIso - 1, null);
            for ($d = $primero; $d->month === $m; $d = $d->addDay()) {
                $fecha = $d->toDateString();
                $relleno = null;
                foreach ($orden as $tipo) {
                    foreach (self::fechas() as $f) {
                        if ($f['tipo'] === $tipo && $f['fin'] && $fecha >= $f['inicio'] && $fecha <= $f['fin']) {
                            $relleno = $tipo;
                        }
                    }
                }
                if ($fecha === '2027-06-06') {
                    $relleno = 'jornada';
                }
                $semana[] = ['dia' => $d->day, 'relleno' => $relleno, 'clave' => isset($clave[$fecha]) && $relleno !== 'jornada'];
                if (count($semana) === 7) {
                    $semanas[] = $semana;
                    $semana = [];
                }
            }
            if ($semana) {
                $semanas[] = array_pad($semana, 7, null);
            }

            $etiquetas = [];
            foreach ($clave as $fecha => $texto) {
                if ((int) substr($fecha, 5, 2) === $m) {
                    $etiquetas[(int) substr($fecha, 8, 2)] = $texto;
                }
            }

            $meses[] = ['titulo' => $nombres[$m].' 2027', 'semanas' => $semanas, 'etiquetas' => $etiquetas];
        }

        return $meses;
    }

    /**
     * Actividades por día para el calendario: cada una sale en todos los días que dura.
     *
     * @return Collection<string, Collection<int, array{clave: string, tipo: string, titulo: string, rango: string}>>
     */
    public static function porDia(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $marcas = [];

        foreach (self::fechas() as $f) {
            $dia = CarbonImmutable::parse($f['inicio'])->max($from->startOfDay());
            $ultimo = CarbonImmutable::parse($f['fin'] ?? $f['inicio'])->min($to->startOfDay());
            for (; $dia->lte($ultimo); $dia = $dia->addDay()) {
                $marcas[$dia->toDateString()][] = ['clave' => $f['clave'], 'tipo' => $f['tipo'], 'titulo' => $f['titulo'], 'rango' => self::rango($f)];
            }
        }

        return collect($marcas)->map(fn ($list) => collect($list));
    }

    /** «14 ene – 12 feb», «6 jun». */
    public static function rango(array $fecha): string
    {
        $meses = [1 => 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        $corta = function (string $d) use ($meses) {
            $c = CarbonImmutable::parse($d);

            return $c->day.' '.$meses[$c->month];
        };
        $texto = $corta($fecha['inicio']);

        return $fecha['fin'] ? $texto.' – '.$corta($fecha['fin']) : $texto;
    }
}
