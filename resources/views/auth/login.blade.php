<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0947aa">
    <title>Iniciar sesión · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,600;1,8..60,600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative isolate min-h-screen overflow-hidden bg-gradient-to-br from-brand-700 via-brand-600 to-ink font-sans text-slate-900 antialiased">
    {{-- Fondo: líneas diagonales y formas suaves con los colores de WeAdvise --}}
    <div class="pointer-events-none absolute inset-0 -z-10 opacity-[0.08] [background-image:repeating-linear-gradient(135deg,white_0_1px,transparent_1px_28px)]"></div>
    <div class="pointer-events-none absolute -top-40 -left-40 -z-10 size-[34rem] rounded-full bg-white/10 blur-3xl"></div>
    <div class="pointer-events-none absolute -right-32 -bottom-48 -z-10 size-[30rem] rounded-full bg-ink/60 blur-3xl"></div>

    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-white shadow-2xl shadow-ink/40 ring-1 ring-white/20">
            <div class="h-1.5 bg-gradient-to-r from-brand-500 via-brand-600 to-ink"></div>

            <div class="px-8 pt-9 pb-8 sm:px-10">
                <div class="text-center">
                    <img src="{{ asset('images/logo-oscuro.svg') }}" alt="WeAdvise" class="mx-auto h-14 w-auto">
                    <h1 class="mt-6 text-2xl font-semibold text-ink">{{ config('app.name') }}</h1>
                    <p class="mt-1 text-sm text-slate-500">Control de actividades y asistencia</p>
                </div>

                {{-- Sin autocompletar: el navegador no debe guardar ni sugerir usuarios en este equipo --}}
                <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5" autocomplete="off">
                    @csrf

                    @if ($errors->any())
                        <div class="flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm text-rose-800" role="alert">
                            <span aria-hidden="true">⚠</span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div>
                        <label for="email" class="label">Correo</label>
                        <input id="email" name="email" type="email" required autofocus autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="nombre@correo.com"
                               class="block w-full rounded-xl border-0 bg-slate-100 px-4 py-3 text-sm text-slate-900 ring-1 ring-transparent transition placeholder:text-slate-400 focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                    </div>

                    <div>
                        <label for="password" class="label">Contraseña</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required autocomplete="new-password"
                                   class="block w-full rounded-xl border-0 bg-slate-100 px-4 py-3 pr-20 text-sm text-slate-900 ring-1 ring-transparent transition focus:bg-white focus:ring-2 focus:ring-brand-500 focus:outline-none">
                            <button type="button" class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg px-2 py-1 text-xs font-medium text-brand-600 hover:bg-brand-50"
                                    onclick="const p=document.getElementById('password');const s=p.type==='password';p.type=s?'text':'password';this.textContent=s?'Ocultar':'Mostrar';">Mostrar</button>
                        </div>
                    </div>

                    <button class="flex w-full items-center justify-center gap-2 rounded-xl bg-ink px-5 py-3 text-base font-medium text-white transition hover:bg-brand-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                        Entrar
                        <span aria-hidden="true">→</span>
                    </button>
                </form>
            </div>

            <div class="border-t border-slate-100 bg-slate-50 px-8 py-4 text-center text-xs text-slate-500 sm:px-10">
                ¿No puedes entrar? Pide ayuda al administrador del sistema.
            </div>
        </div>

        <p class="mt-8 text-xs text-white/60">© {{ date('Y') }} WeAdvise</p>
    </div>
</body>
</html>
