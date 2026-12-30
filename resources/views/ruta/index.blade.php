@extends('layouts.app')

@section('title', 'Ruta electoral')

{{-- Estilo del PDF «Ruta de la candidatura a la Presidencia Municipal PEL 2026-2027» (páginas 2 y 3) --}}
@section('content')
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@800&display=swap" rel="stylesheet">
<style>
    .ruta { --azul: #0038a7; --tinta: #1b2333; --gris: #8a94a6; --rojo: #d62839; --fondo: #f5f7fb; font-family: Inter, ui-sans-serif, system-ui, sans-serif; color: var(--tinta); }
    .ruta-hoja { background: #fff; border-radius: 14px; padding: 28px 32px 24px; box-shadow: 0 1px 3px rgb(27 35 51 / .08); margin-bottom: 24px; }
    .ruta-cab { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; border-bottom: 2px solid var(--azul); padding-bottom: 8px; margin-bottom: 18px; flex-wrap: wrap; }
    .ruta-cab h2 { font-weight: 800; font-size: 30px; line-height: 1.1; color: var(--azul); letter-spacing: -.01em; margin: 0; }
    .ruta-cab span { font-size: 11px; font-weight: 600; letter-spacing: .2em; text-transform: uppercase; color: var(--gris); }
    .ruta-scroll { overflow-x: auto; }
    .ruta-gantt { min-width: 760px; }
    .ruta-fila { display: grid; grid-template-columns: 250px 1fr; align-items: center; min-height: 30px; border-bottom: 1px dotted #d5dbe6; }
    .ruta-fila > b { font-size: 13px; font-weight: 600; padding-right: 8px; }
    .ruta-pista { position: relative; height: 30px; background-image: linear-gradient(to right, #eef1f6 1px, transparent 1px); }
    .ruta-meses { position: relative; height: 26px; }
    .ruta-meses span, .ruta-linea { position: absolute; top: 0; bottom: 0; }
    .ruta-meses span { font-size: 11px; font-weight: 600; letter-spacing: .08em; color: var(--gris); padding-left: 4px; border-left: 1px solid #d5dbe6; }
    .ruta-linea { border-left: 1px solid #eef1f6; }
    .ruta-barra { position: absolute; top: 9px; height: 12px; border-radius: 6px; }
    .ruta-punto { position: absolute; top: 9px; width: 12px; height: 12px; border-radius: 50%; margin-left: -6px; }
    .ruta-etq { position: absolute; top: 7px; font-size: 11px; color: #4a5568; white-space: nowrap; }
    .ruta-leyenda { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-top: 14px; font-size: 12px; }
    .ruta-leyenda i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
    .ruta-mesgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 16px; }
    .ruta-mes { background: var(--fondo); border-radius: 12px; padding: 14px 16px 16px; }
    .ruta-mes h3 { font-weight: 800; font-size: 17px; margin: 0 0 8px; }
    .ruta-dias { display: grid; grid-template-columns: repeat(7, 1fr); gap: 3px; text-align: center; font-size: 12px; font-weight: 600; }
    .ruta-dias .ld { font-size: 10px; color: var(--gris); font-weight: 600; }
    .ruta-dias .d { border-radius: 5px; padding: 3px 0; border: 2px solid transparent; }
    .ruta-dias .clave { border-color: var(--rojo); }
    .ruta-mes ul { list-style: none; margin: 10px 0 0; padding: 0; font-size: 11.5px; }
    .ruta-mes li b { color: var(--rojo); display: inline-block; min-width: 20px; }
    .ruta-como { border: 1.5px dashed #b8c2d3; border-radius: 12px; padding: 14px 16px; font-size: 12px; }
    .ruta-como h3 { font-weight: 800; color: var(--azul); font-size: 15px; margin: 0 0 8px; }
    .ruta-como div { margin: 5px 0; } .ruta-como i { display: inline-block; width: 14px; height: 12px; border-radius: 3px; margin-right: 8px; vertical-align: -1px; }
    .ruta-pie { font-size: 11px; color: var(--gris); margin-top: 18px; }
    @media print { .ruta-hoja { box-shadow: none; padding: 0; break-after: page; } }
</style>

<div class="ruta">
    {{-- Página 2 · La ruta en una sola vista --}}
    <section class="ruta-hoja">
        <div class="ruta-cab"><h2>La ruta en una sola vista</h2><span>Enero – julio 2027</span></div>
        <div class="ruta-scroll">
            <div class="ruta-gantt">
                <div class="ruta-fila" style="border-bottom:0"><b></b>
                    <div class="ruta-meses">
                        @foreach ($meses as $nombre => $pct)
                            <span style="left: {{ $pct }}%">{{ $nombre }}</span>
                        @endforeach
                    </div>
                </div>
                @foreach ($filas as $f)
                    @php $izquierda = $f['fin_pct'] > 62; @endphp
                    <div class="ruta-fila">
                        <b>{{ $f['titulo'] }}</b>
                        <div class="ruta-pista">
                            @foreach ($meses as $pct)
                                <span class="ruta-linea" style="left: {{ $pct }}%"></span>
                            @endforeach
                            @if ($f['ancho'])
                                <span class="ruta-barra" style="left: {{ $f['izq'] }}%; width: {{ $f['ancho'] }}%; background: {{ $f['color'] }}" title="{{ $f['titulo'] }} · {{ $f['etiqueta'] }}"></span>
                            @else
                                <span class="ruta-punto" style="left: {{ $f['izq'] }}%; background: {{ $f['color'] }}" title="{{ $f['titulo'] }} · {{ $f['etiqueta'] }}"></span>
                            @endif
                            @if ($izquierda)
                                <span class="ruta-etq" style="right: calc({{ 100 - $f['izq'] }}% + 10px)">{{ $f['etiqueta'] }}</span>
                            @else
                                <span class="ruta-etq" style="left: calc({{ $f['fin_pct'] }}% + 8px)">{{ $f['etiqueta'] }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="ruta-leyenda">
            @foreach (['precampana' => 'Precampaña', 'registro' => 'Registro', 'campana' => 'Campaña', 'retiro' => 'Retiro de propaganda', 'veda' => 'Veda', 'clave' => 'Fecha límite / acto clave', 'fiscalizacion' => 'Fiscalización INE', 'autoridad' => 'Actividad de autoridad o del partido'] as $tipo => $texto)
                <span><i style="background: {{ $colores[$tipo]['barra'] }}"></i>{{ $texto }}</span>
            @endforeach
        </div>
    </section>

    {{-- Página 3 · Mes por mes --}}
    <section class="ruta-hoja">
        <div class="ruta-cab"><h2>Mes por mes</h2><span>Días marcados en rojo = fecha límite o acto clave</span></div>
        <div class="ruta-mesgrid">
            @foreach ($mesPorMes as $mes)
                <div class="ruta-mes">
                    <h3>{{ $mes['titulo'] }}</h3>
                    <div class="ruta-dias">
                        @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $ld)
                            <span class="ld">{{ $ld }}</span>
                        @endforeach
                        @foreach ($mes['semanas'] as $semana)
                            @foreach ($semana as $dia)
                                @if ($dia)
                                    @php
                                        $rel = $dia['relleno'];
                                        $estilo = $rel === 'jornada' ? 'background:#d62839;color:#fff' : ($rel ? 'background:'.$colores[$rel]['dia'].';color:'.$colores[$rel]['texto'] : '');
                                    @endphp
                                    <span @class(['d', 'clave' => $dia['clave']]) style="{{ $estilo }}">{{ $dia['dia'] }}</span>
                                @else
                                    <span></span>
                                @endif
                            @endforeach
                        @endforeach
                    </div>
                    @if ($mes['etiquetas'])
                        <ul>
                            @foreach ($mes['etiquetas'] as $d => $texto)
                                <li><b>{{ $d }}</b> {{ $texto }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endforeach
            <div class="ruta-como">
                <h3>Cómo leerlo</h3>
                <div><i style="background:#cfe0fb"></i>Precampaña</div>
                <div><i style="background:#1e9e6a"></i>Registro de planillas</div>
                <div><i style="background:#0038a7"></i>Campaña</div>
                <div><i style="background:#6a6f7a"></i>Veda electoral</div>
                <div><i style="background:#d62839"></i>Jornada electoral</div>
                <div><i style="background:#fde3c8"></i>Retiro de propaganda</div>
                <div><i style="border:2px solid #d62839"></i>Fecha límite o acto clave</div>
            </div>
        </div>
        <p class="ruta-pie">Basado en el Calendario del Proceso Electoral Local 2026-2027 del IEEQ.</p>
    </section>
</div>
@endsection
