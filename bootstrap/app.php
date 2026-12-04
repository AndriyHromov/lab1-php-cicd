<?php

use App\Http\Middleware\CheckBillingClient;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Реєстрація аліаса Middleware предметної галузі.
        $middleware->alias([
            'billing.access' => CheckBillingClient::class,
        ]);

        // Винятки стосуються лише JSON API Лаб 5–6 (/invoices, /accounts,
        // /meters/...), який викликається автоматизованими клієнтами з заголовком
        // X-Billing-Client. HTML-форми SSR-інтерфейсу (/ui/*) не потрапляють
        // до цього списку, тому для них CSRF-токен перевіряється звичайним чином.
        $middleware->validateCsrfTokens(except: [
            'invoices',
            'invoices/*',
            'accounts',
            'accounts/*',
            'meters/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sentry перехоплює всі необроблені винятки застосунку.
        // DSN зчитується виключно з .env (SENTRY_LARAVEL_DSN), у тестах він порожній.
        Integration::handles($exceptions);
    })->create();
