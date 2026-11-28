<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackAcesso;
use App\Http\Middleware\TrackPageView;
use App\Http\Middleware\TrustProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            TrustProxies::class,
            HandleInertiaRequests::class,
            TrackPageView::class,
            TrackAcesso::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Retorna JSON para rotas /api/* OU quando o cliente envia Accept: application/json
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->wantsJson(),
        );
    })->create();
