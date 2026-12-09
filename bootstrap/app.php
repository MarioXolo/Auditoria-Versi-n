<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'puede' => \App\Http\Middleware\EnsurePermission::class,
            'active' => \App\Http\Middleware\EnsureUserIsActive::class,
            'agenda.presidente' => \App\Http\Middleware\EnsureCanSeePresidentAgenda::class,
            'solo.agenda' => \App\Http\Middleware\RestrictPresidentAgendaUser::class,
        ]);

        // Detrás de un proxy con HTTPS (p. ej. GitHub Codespaces): TRUSTED_PROXIES=* en el .env
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
