@extends('layouts.app')

@section('title', 'Ruta electoral')

@section('header')
    <div>
        <h1 class="text-2xl font-semibold">Ruta de la candidatura a la Presidencia Municipal</h1>
        <p class="text-sm text-slate-500">Proceso Electoral Local 2026-2027 · Querétaro · enero a julio de 2027. Solo la ven los usuarios con este permiso.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="#calendario" class="btn btn-secondary">Ver calendario</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Imprimir / PDF</button>
    </div>
@endsection

@section('content')
    @if ($proxima)
        <div class="card mb-5 flex flex-wrap items-center gap-3 p-4">
            <span class="text-sm text-slate-500">Lo que sigue:</span>
            <span class="badge {{ $tipos[$proxima['tipo']]['chip'] }}">{{ $proxima['rango'] }}</span>
            <span class="font-medium">{{ $proxima['titulo'] }}</span>
        </div>
    @endif

    {{-- Calendario mensual de la ruta (enero a julio de 2027) --}}
    @php $titulo = ucfirst($mes->translatedFormat('F Y')); @endphp
    <section id="calendario" class="mb-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">Calendario · {{ $titulo }}</h2>
            <div class="flex items-center gap-2 print:hidden">
                @if ($mesAnterior)
                    <a href="{{ route('ruta.index', ['mes' => $mesAnterior->format('Y-m')]) }}#calendario" class="btn btn-secondary px-3" aria-label="Mes anterior">←</a>
                @endif
                <span class="min-w-36 text-center font-semibold">{{ $titulo }}</span>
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
                                <a href="#{{ $r['clave'] }}" title="{{ $r['titulo'] }} · {{ $r['detalle'] }}"
                                   class="mb-1 block rounded px-1.5 py-0.5 text-[11px] leading-tight font-medium hover:brightness-95 {{ $tipos[$r['tipo']]['chip'] }}">{{ $r['titulo'] }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        {{-- En celular: solo los días con fecha --}}
        <div class="card overflow-hidden md:hidden print:hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($marcas->sortKeys() as $fecha => $lista)
                    @foreach ($lista as $r)
                        <li class="flex items-center gap-3 px-4 py-2.5 text-sm">
                            <span class="w-24 shrink-0 font-semibold">{{ \Carbon\Carbon::parse($fecha)->translatedFormat('j \d\e F') }}</span>
                            <span class="badge {{ $tipos[$r['tipo']]['chip'] }}">{{ $r['titulo'] }}</span>
                        </li>
                    @endforeach
                @empty
                    <li class="px-4 py-6 text-center text-sm text-slate-500">Sin fechas de la ruta en {{ $titulo }}.</li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- La ruta en una sola vista --}}
    <section class="card mb-6 overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-3">
            <h2 class="font-semibold">Fechas y obligaciones</h2>
        </div>
        <ul class="divide-y divide-slate-100">
            @foreach ($fechas as $f)
                <li id="{{ $f['clave'] }}" @class(['flex flex-col gap-1 gap-x-4 px-5 py-3 sm:flex-row sm:items-center', 'opacity-60' => $f['pasada']])>
                    <span class="w-36 shrink-0 font-semibold tabular-nums">{{ $f['rango'] }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium">{{ $f['titulo'] }}</span>
                        <span class="block text-sm text-slate-600">{{ $f['detalle'] }}</span>
                    </span>
                    <span class="badge shrink-0 {{ $tipos[$f['tipo']]['chip'] }}">{{ $tipos[$f['tipo']]['label'] }}</span>
                </li>
            @endforeach
        </ul>
        <p class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
            Fiscalización: los plazos de los informes de gastos no vienen en el calendario del IEEQ. Los fija el INE en el acuerdo INE/CG570/2026 (29 de septiembre de 2026): informe de precampaña el 15 de febrero y primer informe de campaña el 6 de mayo. Los informes siguientes se entregan en las fechas que marca ese acuerdo.
        </p>
    </section>

    {{-- Etapa por etapa --}}
    <h2 class="mb-3 font-semibold">Tus obligaciones, etapa por etapa</h2>
    <div class="mb-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($etapas as $etapa)
            <section class="card p-4 print:break-inside-avoid">
                <h3 class="font-semibold">{{ $etapa['nombre'] }}</h3>
                <p class="mb-2 text-sm text-slate-500">{{ $etapa['periodo'] }}</p>
                <ul class="space-y-1.5 text-sm">
                    @foreach ($etapa['hacer'] as $t)
                        <li class="flex gap-2"><span class="font-bold text-emerald-600">✓</span><span>{{ $t }}</span></li>
                    @endforeach
                    @foreach ($etapa['evitar'] as $t)
                        <li class="flex gap-2"><span class="font-bold text-rose-600">✕</span><span>{{ $t }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <section class="card p-4 print:break-inside-avoid">
            <h2 class="mb-2 font-semibold">Líneas rojas</h2>
            <ul class="space-y-1.5 text-sm">
                @foreach ($lineasRojas as $t)
                    <li class="flex gap-2"><span class="font-bold text-rose-600">✕</span><span>{{ $t }}</span></li>
                @endforeach
            </ul>
        </section>
        <section class="card p-4 print:break-inside-avoid">
            <h2 class="mb-2 font-semibold">Fiscalización ante el INE</h2>
            <ul class="space-y-1.5 text-sm">
                @foreach ($fiscalizacion as $t)
                    <li class="flex gap-2"><span class="font-bold text-emerald-700">$</span><span>{{ $t }}</span></li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-slate-600">Si hoy ocupas un cargo público: la separación de funciones vence el 8 de marzo de 2027 (art. 14 fr. V LEEQ). Si buscas la reelección o tu cargo tiene reglas propias, confirma tu caso con el área jurídica antes de esa fecha.</p>
        </section>
    </div>

    <section class="card mb-6 p-4 print:break-inside-avoid">
        <h2 class="mb-3 font-semibold">Lista de verificación</h2>
        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($verificacion as $cuando => $items)
                <div>
                    <h3 class="mb-1 text-sm font-semibold">{{ $cuando }}</h3>
                    <ul class="space-y-1 text-sm">
                        @foreach ($items as $t)
                            <li class="flex gap-2"><span class="text-slate-400">☐</span><span>{{ $t }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <p class="text-xs text-slate-500">
        Basado en el Calendario del Proceso Electoral Local 2026-2027 del IEEQ (documento de trabajo, diciembre de 2026). Las fechas pueden cambiar por acuerdos del INE, del IEEQ o de los tribunales electorales (art. 61 fr. XXXIV inciso d LEEQ). Es una guía práctica y no sustituye la asesoría jurídica del partido.
    </p>
@endsection
