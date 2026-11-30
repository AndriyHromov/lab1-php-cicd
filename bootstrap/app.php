<?php

use App\Http\Middleware\CheckBillingClient;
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
        // Реєстрація аліаса Middleware предметної галузі.
        $middleware->alias([
            'billing.access' => CheckBillingClient::class,
        ]);

        // Тимчасове вимкнення CSRF для консольного тестування JSON-маршрутів.
        $middleware->validateCsrfTokens(except: [
            'invoices',
            'invoices/*',
            'accounts',
            'accounts/*',
            'meters/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
