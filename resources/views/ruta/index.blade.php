@extends('layouts.app')

@section('title', 'Ruta electoral')

@section('header')
    <div>
        <h1 class="text-2xl font-semibold">Ruta electoral</h1>
        <p class="text-sm text-slate-500">Proceso Electoral Local 2026-2027 · Querétaro · enero a julio de 2027.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="window.print()" class="btn btn-primary">Imprimir / PDF</button>
    </div>
@endsection

@section('content')
    {{-- Calendario mensual de la ruta (enero a julio de 2027) --}}
    @php $titulo = ucfirst($mes->translatedFormat('F Y')); @endphp
    <section id="calendario">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">{{ $titulo }}</h2>
            <div class="flex items-center gap-2 print:hidden">
                @if ($mesAnterior)
                    <a href="{{ route('ruta.index', ['mes' => $mesAnterior->format('Y-m')]) }}#calendario" class="btn btn-secondary px-3" aria-label="Mes anterior">←</a>
                @endif
                @if ($mesSiguiente)
                    <a href="{{ route('ruta.index', ['mes' => $mesSiguiente->format('Y-m')]) }}#calendario" class="btn btn-secondary px-3" aria-label="Mes siguiente">→</a>
                @endif
            </div>
        </div>
        <div class="mb-3 flex flex-wrap gap-2 text-xs">
            @foreach ($tipos as $t)
                <span class="badge {{ $t['chip'] }}">{{ $t['label'] }}</span>
            @endforeach
        </div>

        {{-- Cuadrícula (escritorio e impresión) --}}
        <div class="hidden overflow-hidden rounded-xl border border-slate-300 bg-white md:block print:block">
            <div class="grid grid-cols-7 border-b border-slate-300 bg-slate-50 text-center text-xs font-semibold tracking-wide text-slate-500 uppercase">
                @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $nombre)
                    <div class="py-2">{{ $nombre }}</div>
                @endforeach
            </div>
            @foreach ($semanas as $semana)
                <div class="grid grid-cols-7 border-b border-slate-200 last:border-b-0 print:break-inside-avoid">
                    @foreach ($semana as $dia)
                        @php $enMes = $dia->month === $mes->month; @endphp
                        <div @class(['min-h-28 border-r border-slate-200 p-1.5 last:border-r-0', 'bg-slate-50/80' => ! $enMes])>
                            <span @class([
                                'mb-1 grid size-6 place-items-center rounded-full text-xs font-semibold',
                                'bg-brand-600 text-white' => $dia->isToday(),
                                'text-slate-800' => $enMes && ! $dia->isToday(),
                                'text-slate-400' => ! $enMes,
                            ])>{{ $dia->day }}</span>
                            @foreach ($marcas[$dia->toDateString()] ?? [] as $r)
                                <span title="{{ $r['titulo'] }} · {{ $r['rango'] }}"
                                      class="mb-1 block truncate rounded px-1.5 py-0.5 text-[11px] leading-tight font-medium print:whitespace-normal {{ $tipos[$r['tipo']]['chip'] }}">{{ $r['titulo'] }}</span>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- En celular: las actividades del mes, una vez cada una --}}
        <div class="card overflow-hidden md:hidden print:hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($marcas->sortKeys()->flatten(1)->unique('clave') as $r)
                    <li class="flex items-center gap-3 px-4 py-2.5 text-sm">
                        <span class="w-32 shrink-0 font-semibold tabular-nums">{{ $r['rango'] }}</span>
                        <span class="badge {{ $tipos[$r['tipo']]['chip'] }}">{{ $r['titulo'] }}</span>
                    </li>
                @empty
                    <li class="px-4 py-6 text-center text-sm text-slate-500">Sin actividades de la ruta en {{ $titulo }}.</li>
                @endforelse
            </ul>
        </div>
    </section>
@endsection
