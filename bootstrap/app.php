<?php

use App\Http\Middleware\EnsureFrontendApiKey;
use App\Http\Middleware\PreventVerifiedKyc;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'kyc_verified' => PreventVerifiedKyc::class,
            'api.key' => EnsureFrontendApiKey::class,
        ]);

        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->expectsJson()
                ? null
                : 'https://investors.fadawebs.com/login'
        );
    })
    
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
