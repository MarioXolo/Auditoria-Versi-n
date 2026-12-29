<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1d1d1b">
    <title>@yield('title', 'Panel') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;1,8..60,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
@php
    $me = auth()->user();
    $nav = [];
    // Orden del menú: Dashboard, Actividades, Calendario, Agenda del Presidente, Cuaderno Maestro,
    // Minutas, Organigrama, Catálogos, Asistencia, Usuarios. (Equipos ya no se usan: cada encargado tiene su número.) Cada quien ve lo que su rol o perfil permite.
    $nav[] = ['route' => 'dashboard', 'match' => 'dashboard', 'label' => $me->seesEverything() ? 'Dashboard' : 'Mi dashboard', 'icon' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z'];
    $nav[] = ['route' => 'activities.index', 'match' => 'activities.*', 'label' => 'Actividades', 'icon' => 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11'];
    $nav[] = ['route' => 'calendar.index', 'match' => 'calendar.*', 'label' => 'Calendario', 'icon' => 'M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1zm3 8h2m3 0h2m-7 3h2'];
    if ($me->veRutaElectoral()) {
        $nav[] = ['route' => 'ruta.index', 'match' => 'ruta.*', 'label' => 'Ruta electoral', 'icon' => 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7'];
    }
    if ($me->puedeVerAgendaPresidente()) {
        $nav[] = ['route' => 'president.index', 'match' => 'president.*', 'label' => 'Agenda del Presidente', 'icon' => 'M8 3v3m8-3v3M4 9h16M5 5h14a1 1 0 011 1v13a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1zm7 7l1.2 2.4 2.6.4-1.9 1.8.5 2.6L12 18l-2.4 1.2.5-2.6-1.9-1.8 2.6-.4z'];
    }
    if ($me->puedeVerCuaderno()) {
        $nav[] = ['route' => 'campaigns.index', 'match' => 'campaigns.*', 'label' => 'Cuaderno Maestro', 'icon' => 'M6 3h11a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6V3Zm0 0v18M3 7h3m-3 5h3m-3 5h3m4-9h5'];
    }
    if ($me->puede('minutas')) {
        $nav[] = ['route' => 'minutes.index', 'match' => 'minutes.*', 'label' => 'Minutas', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'];
    }
    if ($me->puede('organigrama')) {
        $nav[] = ['route' => 'org.index', 'match' => 'org.*', 'label' => 'Organigrama', 'icon' => 'M12 3v4m0 0H7a2 2 0 00-2 2v3m7-5h5a2 2 0 012 2v3M9 3h6v4H9zM2 12h6v4H2zm14 0h6v4h-6zm-7 5h6v4H9zm3-1v1'];
    }
    if ($me->puede('catalogos')) {
        $nav[] = ['route' => 'catalogs.index', 'match' => 'catalogs.*', 'label' => 'Catálogos', 'icon' => 'M4 6a2 2 0 012-2h3l2 2h7a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm4 6h8m-8 4h5'];
    }
    if ($me->isAdmin()) {
        $nav[] = ['route' => 'attendance.index', 'match' => 'attendance.*', 'label' => 'Asistencia', 'icon' => 'M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z'];
    }
    // El puesto Agenda del Presidente solo ve su agenda
    if ($me->soloAgendaPresidente()) {
        $nav = array_values(array_filter($nav, fn ($i) => $i['route'] === 'president.index'));
    }
    if ($me->seesEverything() && ! $me->soloAgendaPresidente()) {
        $nav[] = ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Usuarios', 'icon' => 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2m22 0v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75M13 7a4 4 0 11-8 0 4 4 0 018 0z'];
    }
@endphp

<div class="lg:flex">
    {{-- Barra lateral (escritorio) / barra superior (móvil) --}}
    <aside class="bg-ink text-white print:hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col">
        <div class="flex items-center justify-between px-4 py-4 lg:px-5 lg:py-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <img src="{{ asset('images/logo.svg') }}" alt="WeAdvise" class="h-7 w-auto">
                <span class="text-sm font-semibold leading-tight">{{ config('app.name') }}</span>
            </a>
            <label for="nav-toggle" class="cursor-pointer rounded-md p-2 hover:bg-white/10 lg:hidden" aria-label="Abrir menú">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </label>
        </div>

        <input type="checkbox" id="nav-toggle" class="peer hidden">
        <nav class="hidden flex-1 flex-col gap-1 px-3 pb-4 peer-checked:flex lg:flex">
            @foreach ($nav as $item)
                <a href="{{ route($item['route']) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($item['match'])])>
                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach

            <div class="mt-4 border-t border-white/10 pt-4 lg:mt-auto">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg px-3 py-2 hover:bg-white/10">
                    <span class="grid size-8 place-items-center rounded-full bg-white/15 text-xs font-semibold">{{ $me->initials() }}</span>
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-medium">{{ $me->name }}</span>
                        <span class="block text-xs text-slate-300">{{ $me->puestoLabel() }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                    @csrf
                    <button class="nav-link w-full">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-8 print:p-0">
        <div class="mx-auto max-w-7xl print:max-w-none">
            @hasSection('header')
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between print:hidden">
                    @yield('header')
                </div>
            @endif

            @if (session('status'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 print:hidden">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>
@stack('scripts')
</body>
</html>
