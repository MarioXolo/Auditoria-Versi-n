<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <title>Iniciar sesión · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;1,8..60,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    // Si se sube una foto propia a public/images/login-foto.jpg, el panel derecho la usa.
    $foto = file_exists(public_path('images/login-foto.jpg')) ? asset('images/login-foto.jpg') : null;
@endphp
<body class="min-h-screen bg-white font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen">

        {{-- Lado izquierdo: logo arriba y el formulario --}}
        <div class="flex w-full flex-col px-6 py-6 sm:px-10 lg:w-[56%] lg:px-14 lg:py-8">
            <img src="{{ asset('images/logo-oscuro.svg') }}" alt="WeAdvise" class="h-9 w-auto self-start sm:h-10">

            <main class="flex flex-1 items-center justify-center py-10">
                <div class="w-full max-w-md">
                    <h1 class="text-3xl font-bold tracking-tight text-ink">Bienvenido de nuevo</h1>
                    <p class="mt-2 text-base text-slate-500">Entra al {{ config('app.name') }} con el correo y la contraseña de tu cuenta.</p>

                    <div class="mt-6 rounded-xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-700">
                        Revisa tus actividades asignadas y su avance desde la compu o el celular.
                    </div>

                    {{-- Sin autocompletar: el navegador no debe guardar ni sugerir usuarios en este equipo --}}
                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-7 space-y-5" autocomplete="off">
                        @csrf

                        @if ($errors->any())
                            <div class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                                <span aria-hidden="true">⚠</span>
                                <span>{{ $errors->first() }}</span>
                            </div>
                        @endif

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Correo</label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-7 9a7 7 0 1 1 14 0H3Z"/></svg>
                                <input id="email" name="email" type="email" required autofocus autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="nombre@correo.com"
                                       class="block w-full rounded-xl border border-slate-300 bg-white py-3.5 pr-4 pl-12 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Contraseña</label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg>
                                <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Contraseña"
                                       class="block w-full rounded-xl border border-slate-300 bg-white py-3.5 pr-14 pl-12 text-base text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 focus:outline-none">
                                <button type="button" aria-label="Mostrar contraseña" title="Mostrar contraseña"
                                        class="absolute top-1/2 right-3 grid size-9 -translate-y-1/2 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                        onclick="const p=document.getElementById('password');const s=p.type==='password';p.type=s?'text':'password';this.setAttribute('aria-label',s?'Ocultar contraseña':'Mostrar contraseña');this.classList.toggle('text-brand-600',s);">
                                    <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z"/><path fill-rule="evenodd" d="M.66 10.59a1.65 1.65 0 0 1 0-1.18C2.05 5.6 5.7 3 10 3s7.95 2.6 9.34 6.41c.14.38.14.8 0 1.18C17.95 14.4 14.3 17 10 17S2.05 14.4.66 10.59ZM14 10a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z" clip-rule="evenodd"/></svg>
                                </button>
                            </div>
                        </div>

                        <button class="w-full rounded-xl bg-brand-600 py-3.5 text-base font-semibold text-white shadow-lg shadow-brand-600/20 transition hover:bg-brand-700 focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/30">Entrar</button>
                    </form>

                    <div class="mt-8 border-t border-slate-200 pt-6 text-center text-sm text-slate-500">
                        ¿No puedes entrar? Pide ayuda al administrador del sistema.
                    </div>
                </div>
            </main>

            <p class="text-xs text-slate-400">© {{ date('Y') }} WeAdvise</p>
        </div>

        {{-- Lado derecho: imagen grande con esquinas redondeadas (solo en compu) --}}
        <aside class="hidden p-4 lg:block lg:w-[44%]">
            <div class="relative isolate h-full overflow-hidden rounded-3xl bg-ink">
                @if ($foto)
                    <img src="{{ $foto }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover">
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink/80 via-ink/10 to-transparent"></div>
                @else
                    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-500 via-brand-700 to-ink"></div>
                    <div class="pointer-events-none absolute inset-0 -z-10 opacity-[0.08] [background-image:linear-gradient(to_right,white_1px,transparent_1px),linear-gradient(to_bottom,white_1px,transparent_1px)] [background-size:48px_48px]"></div>
                    <div class="pointer-events-none absolute -top-24 -right-24 -z-10 size-96 rounded-full bg-white/10 blur-3xl"></div>
                    <img src="{{ asset('images/logo.svg') }}" alt="" class="pointer-events-none absolute -right-16 bottom-28 -z-10 w-[85%] opacity-[0.12]">
                @endif

                <div class="flex h-full flex-col justify-end p-10 text-white">
                    <p class="text-xs font-semibold tracking-[0.2em] text-white/70 uppercase">Plataforma de gestión</p>
                    <p class="mt-3 max-w-sm text-3xl leading-tight font-semibold">{{ config('app.name') }}</p>
                    <p class="mt-3 max-w-sm text-base text-white/80">Control de actividades y asistencia, en un solo lugar.</p>
                </div>
            </div>
        </aside>
    </div>
</body>
</html>
