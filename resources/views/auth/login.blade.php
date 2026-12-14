<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1d1d1b">
    <title>Iniciar sesión · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;1,8..60,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

        {{-- Panel de marca (en celular queda arriba, más corto) --}}
        <aside class="relative isolate overflow-hidden bg-ink px-8 py-10 text-white sm:px-12 lg:flex lg:flex-col lg:justify-between lg:py-14">
            <div class="pointer-events-none absolute -top-32 -right-24 -z-10 size-[28rem] rounded-full bg-brand-500/30 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 -z-10 size-[26rem] rounded-full bg-brand-700/25 blur-3xl"></div>
            <div class="pointer-events-none absolute inset-0 -z-10 opacity-[0.07] [background-image:linear-gradient(to_right,white_1px,transparent_1px),linear-gradient(to_bottom,white_1px,transparent_1px)] [background-size:44px_44px]"></div>

            <img src="{{ asset('images/logo.svg') }}" alt="WeAdvise" class="h-12 w-auto self-start sm:h-14">

            <div class="mt-10 max-w-md lg:mt-0">
                <p class="text-xs font-semibold tracking-[0.2em] text-brand-100/80 uppercase">Plataforma de gestión</p>
                <h1 class="mt-3 text-3xl leading-tight font-semibold sm:text-4xl lg:text-5xl">{{ config('app.name') }}</h1>
                <p class="mt-4 text-base text-slate-300">Control de actividades y asistencia, en un solo lugar.</p>

                <ul class="mt-8 hidden space-y-3 text-sm text-slate-300 lg:block">
                    <li class="flex items-center gap-3">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-500/20 text-brand-100">✓</span>
                        Actividades asignadas y su avance al día
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-500/20 text-brand-100">✓</span>
                        Asistencia y evidencias de cada equipo
                    </li>
                    <li class="flex items-center gap-3">
                        <span class="grid size-7 place-items-center rounded-full bg-brand-500/20 text-brand-100">✓</span>
                        Cada usuario ve solo lo que le corresponde
                    </li>
                </ul>
            </div>

            <p class="mt-10 hidden text-xs text-slate-500 lg:block">© {{ date('Y') }} WeAdvise</p>
        </aside>

        {{-- Formulario --}}
        <main class="flex items-center justify-center px-6 py-12 sm:px-12">
            <div class="w-full max-w-sm">
                <h2 class="font-serif text-2xl font-semibold tracking-tight text-ink">Bienvenido</h2>
                <p class="mt-1 text-sm text-slate-500">Entra con el correo y la contraseña de tu cuenta.</p>

                {{-- Sin autocompletar: el navegador no debe guardar ni sugerir usuarios en este equipo --}}
                <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5" autocomplete="off">
                    @csrf

                    @if ($errors->any())
                        <div class="flex items-start gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm text-rose-800" role="alert">
                            <span aria-hidden="true">⚠</span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div>
                        <label for="email" class="label">Correo</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 4a2 2 0 0 0-2 2v.4l9 5.1 9-5.1V6a2 2 0 0 0-2-2H3Z"/><path d="m19 8.7-8.5 4.8a1 1 0 0 1-1 0L1 8.7V14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8.7Z"/></svg>
                            <input id="email" name="email" type="email" required autofocus autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="nombre@correo.com" class="input py-2.5 pl-9">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="label">Contraseña</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg>
                            <input id="password" name="password" type="password" required autocomplete="new-password" class="input py-2.5 pr-20 pl-9">
                            <button type="button" class="absolute top-1/2 right-2 -translate-y-1/2 rounded-md px-2 py-1 text-xs font-medium text-brand-600 hover:bg-brand-50"
                                    onclick="const p=document.getElementById('password');const s=p.type==='password';p.type=s?'text':'password';this.textContent=s?'Ocultar':'Mostrar';">Mostrar</button>
                        </div>
                    </div>

                    <button class="btn btn-primary w-full py-2.5 text-base shadow-lg shadow-brand-600/25">Entrar</button>
                </form>

                <p class="mt-8 text-center text-xs text-slate-400">¿No puedes entrar? Pide ayuda al administrador del sistema.</p>
            </div>
        </main>
    </div>
</body>
</html>
