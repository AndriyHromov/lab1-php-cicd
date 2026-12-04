<?php

declare(strict_types=1);

use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\SystemInfoController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\DiagnosticsController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\InvoiceController;
use App\Http\Controllers\Web\InvoiceReportController;
use App\Http\Controllers\Web\LegacyAccountController;
use App\Http\Controllers\Web\LegacyInvoiceController;
use App\Http\Controllers\Web\LegacyMeterReadingController;
use App\Http\Controllers\Web\ResourceController;
use App\Support\UiEntityRegistry;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Нересурсні маршрути (без closures — сумісні з route:cache)
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/health', HealthCheckController::class)->name('health');
Route::get('/system-info', SystemInfoController::class)->name('system-info');

/*
|--------------------------------------------------------------------------
| Сесійна автентифікація Blade-інтерфейсу
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLoginForm'])->middleware('guest')->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest')->name('login.store');
Route::get('/register', [AuthController::class, 'showRegisterForm'])->middleware('guest')->name('register');
Route::post('/register', [AuthController::class, 'register'])->middleware('guest')->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Діагностика Sentry (для авторизованого користувача)
|--------------------------------------------------------------------------
*/
Route::get('/debug/sentry', [DiagnosticsController::class, 'triggerSentryException'])
    ->middleware('auth')
    ->name('debug.sentry');

/*
|--------------------------------------------------------------------------
| JSON API Лаб 5–6: ресурсні маршрути з Route Model Binding
|--------------------------------------------------------------------------
*/
Route::apiResource('invoices', LegacyInvoiceController::class)
    ->middlewareFor(['store'], 'billing.access');

Route::apiResource('accounts', LegacyAccountController::class)
    ->middlewareFor(['store'], 'billing.access');

// Вкладені покажчики: scoped-прив'язка захищає від IDOR.
Route::apiResource('meters.readings', LegacyMeterReadingController::class)
    ->scoped()
    ->middlewareFor(['store'], 'billing.access');

Route::get('/catalog/providers', [CatalogController::class, 'providers'])->name('catalog.providers');
Route::get('/catalog/providers/{provider}', [CatalogController::class, 'provider'])->name('catalog.providers.show');
Route::get('/catalog/tariffs', [CatalogController::class, 'tariffs'])->name('catalog.tariffs');

Route::get('/reports/invoices', [InvoiceReportController::class, 'summary'])->name('reports.invoices.summary');

/*
|--------------------------------------------------------------------------
| SSR-інтерфейс: Route::resource для всіх сутностей предметної галузі
|--------------------------------------------------------------------------
*/
$writeMethods = ['create', 'store', 'edit', 'update', 'destroy'];

// Головна сутність має власний тонкий контролер і спільний InvoiceService.
Route::resource('ui/invoices', InvoiceController::class)
    ->names('ui.invoices')
    ->parameters(['invoices' => 'invoice'])
    ->middlewareFor($writeMethods, 'auth');

// Решта сутностей обслуговує універсальний контролер + UiEntityService.
foreach (UiEntityRegistry::slugs() as $entity) {
    if ($entity === 'invoices') {
        continue;
    }

    Route::resource('ui/'.$entity, ResourceController::class)
        ->names('ui.'.$entity)
        ->parameters([$entity => 'id'])
        ->middlewareFor($writeMethods, 'auth');
}
