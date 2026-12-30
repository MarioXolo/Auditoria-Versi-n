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

    /**
     * Actividades de «La ruta en una sola vista» (página 2 del PDF), con el nombre tal como viene ahí.
     * Pedido del cliente (30 dic): en el calendario solo estas actividades en sus fechas; lo demás no.
     *
     * @return list<array{clave: string, inicio: string, fin: ?string, titulo: string, tipo: string}>
     */
    public static function fechas(): array
    {
        return [
            ['clave' => 'topes', 'inicio' => '2027-01-01', 'fin' => '2027-01-13', 'tipo' => 'autoridad', 'titulo' => 'Topes de gasto (IEEQ)'],
            ['clave' => 'precampana', 'inicio' => '2027-01-14', 'fin' => '2027-02-12', 'tipo' => 'precampana', 'titulo' => 'Precampaña'],
            ['clave' => 'retiro-precampana', 'inicio' => '2027-02-13', 'fin' => '2027-02-19', 'tipo' => 'retiro', 'titulo' => 'Retiro propaganda precampaña'],
            ['clave' => 'informe-precampana', 'inicio' => '2027-02-15', 'fin' => null, 'tipo' => 'fiscalizacion', 'titulo' => 'Informe de gastos de precampaña'],
            ['clave' => 'separacion', 'inicio' => '2027-03-08', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Separación de servidores públicos'],
            ['clave' => 'plataforma', 'inicio' => '2027-04-06', 'fin' => null, 'tipo' => 'autoridad', 'titulo' => 'Plataforma electoral (partido)'],
            ['clave' => 'registro', 'inicio' => '2027-04-07', 'fin' => '2027-04-11', 'tipo' => 'registro', 'titulo' => 'Registro de planillas'],
            ['clave' => 'representantes', 'inicio' => '2027-04-16', 'fin' => '2027-05-24', 'tipo' => 'autoridad', 'titulo' => 'Representantes ante casillas (INE)'],
            ['clave' => 'procedencia', 'inicio' => '2027-04-18', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Procedencia de registros'],
            ['clave' => 'campana', 'inicio' => '2027-04-19', 'fin' => '2027-06-02', 'tipo' => 'campana', 'titulo' => 'Campaña (45 días)'],
            ['clave' => 'informe-campana', 'inicio' => '2027-05-06', 'fin' => null, 'tipo' => 'fiscalizacion', 'titulo' => '1er informe de gastos de campaña'],
            ['clave' => 'veda', 'inicio' => '2027-06-03', 'fin' => '2027-06-05', 'tipo' => 'veda', 'titulo' => 'Veda electoral'],
            ['clave' => 'jornada', 'inicio' => '2027-06-06', 'fin' => null, 'tipo' => 'clave', 'titulo' => 'Jornada electoral'],
            ['clave' => 'computo', 'inicio' => '2027-06-09', 'fin' => null, 'tipo' => 'autoridad', 'titulo' => 'Cómputo municipal (desde 9 jun)'],
            ['clave' => 'retiro-campana', 'inicio' => '2027-07-06', 'fin' => null, 'tipo' => 'retiro', 'titulo' => 'Retiro de propaganda de campaña (hasta 6 jul)'],
        ];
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
