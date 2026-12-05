<?php

use App\Http\Middleware\SetRobotsDirectives;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::group([], base_path('routes/studio.php'));
            Route::middleware('web')->group(base_path('routes/store.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SetRobotsDirectives::class);
        $middleware->redirectGuestsTo(function (Request $request): string {
            if (! $request->routeIs('*.store.*')) {
                return route('filament.studio.auth.login');
            }

            $destination = match (true) {
                $request->routeIs('*.store.support*') => ['next' => 'support'],
                $request->routeIs('*.store.orders', '*.store.order') => ['next' => 'orders'],
                $request->routeIs('*.store.profile*') => ['next' => 'profile'],
                default => [],
            };

            return route(str($request->route()->getName())->before('.').'.store.login', $destination);
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['code', 'receipt_text']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
