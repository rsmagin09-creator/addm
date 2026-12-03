<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\ResolvePollLink;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->redirectUsersTo('/admin/polls');

        $middleware->alias([
            'staff' => EnsureStaff::class,
            'api.token' => AuthenticateApiToken::class,
            'poll.link' => ResolvePollLink::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API всегда отвечает JSON (401/404/429)
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })
    ->create();
