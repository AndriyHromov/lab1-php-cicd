<?php

declare(strict_types=1);

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceReportController;
use App\Http\Controllers\MeterReadingController;
use App\Http\Controllers\Ui\ResourceController;
use App\Http\Controllers\WebAuthController;
use App\Support\UiEntityRegistry;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Головна сторінка (SSR, Blade)
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('home'))->name('home');

/*
|--------------------------------------------------------------------------
| Сесійна автентифікація Blade-інтерфейсу (Лаб 8)
|--------------------------------------------------------------------------
| Гість бачить лише форми входу/реєстрації; після входу сесія
| зберігає користувача, а вихід інвалідовує сесію та CSRF-токен.
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [WebAuthController::class, 'login'])->name('login.store');

    Route::get('/register', [WebAuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [WebAuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [WebAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Службові (нересурсні) маршрути
|--------------------------------------------------------------------------
*/

Route::get('/health', fn () => response()->json([
    'status' => 'OK',
    'timestamp' => now(),
]));

Route::get('/system-info', fn () => response()->json([
    'application' => config('app.name'),
    'laravel' => app()->version(),
    'php' => PHP_VERSION,
    'domain' => 'Система оплати комунальних послуг',
]));

/*
|--------------------------------------------------------------------------
| Ресурсна група головної сутності Invoice (префікс /invoices)
| JSON API Лаб 5–6 збережено для сумісності з автоматизованими тестами.
|--------------------------------------------------------------------------
*/

Route::prefix('invoices')->name('invoices.')->group(function (): void {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');

    Route::post('/', [InvoiceController::class, 'store'])
        ->middleware('billing.access')
        ->name('store');

    Route::get('/{id}', [InvoiceController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::match(['put', 'patch'], '/{id}', [InvoiceController::class, 'update'])
        ->whereNumber('id')
        ->name('update');

    Route::delete('/{id}', [InvoiceController::class, 'destroy'])
        ->whereNumber('id')
        ->name('destroy');
});

/*
|--------------------------------------------------------------------------
| Ресурсна група особових рахунків (префікс /accounts)
| Демонструє зв'язки 1:M та M:M (sync тарифів).
|--------------------------------------------------------------------------
*/

Route::prefix('accounts')->name('accounts.')->group(function (): void {
    Route::get('/', [AccountController::class, 'index'])->name('index');

    Route::post('/', [AccountController::class, 'store'])
        ->middleware('billing.access')
        ->name('store');

    Route::get('/{id}', [AccountController::class, 'show'])
        ->whereNumber('id')
        ->name('show');

    Route::match(['put', 'patch'], '/{id}', [AccountController::class, 'update'])
        ->whereNumber('id')
        ->name('update');

    Route::delete('/{id}', [AccountController::class, 'destroy'])
        ->whereNumber('id')
        ->name('destroy');
});

/*
|--------------------------------------------------------------------------
| Вкладені маршрути показників лічильника (1:M)
|--------------------------------------------------------------------------
*/

Route::prefix('meters/{meter}/readings')->name('meters.readings.')->group(function (): void {
    Route::get('/', [MeterReadingController::class, 'index'])->name('index');

    Route::post('/', [MeterReadingController::class, 'store'])
        ->middleware('billing.access')
        ->name('store');

    Route::get('/{reading}', [MeterReadingController::class, 'show'])->name('show');

    Route::delete('/{reading}', [MeterReadingController::class, 'destroy'])->name('destroy');
});

/*
|--------------------------------------------------------------------------
| Довідник каталогу послуг (1:M: Provider -> Tariff)
|--------------------------------------------------------------------------
*/

Route::prefix('catalog')->name('catalog.')->group(function (): void {
    Route::get('/providers', [CatalogController::class, 'providers'])->name('providers');
    Route::get('/providers/{provider}', [CatalogController::class, 'provider'])->name('providers.show');
    Route::get('/tariffs', [CatalogController::class, 'tariffs'])->name('tariffs');
});

/*
|--------------------------------------------------------------------------
| Сервісний контролер звітності (префікс /reports)
|--------------------------------------------------------------------------
*/

Route::prefix('reports')->name('reports.')->group(function (): void {
    Route::get('/invoices', [InvoiceReportController::class, 'summary'])
        ->name('invoices.summary');
});

/*
|--------------------------------------------------------------------------
| HTML-інтерфейс (SSR) для всіх сутностей предметної галузі
|--------------------------------------------------------------------------
| Усі ці маршрути проходять через web middleware, тобто CSRF-токен
| перевіряється для POST/PUT/DELETE (на відміну від JSON API вище).
*/

foreach (UiEntityRegistry::slugs() as $entity) {
    Route::prefix('ui/'.$entity)
        ->name('ui.'.$entity.'.')
        ->controller(ResourceController::class)
        ->group(function () use ($entity): void {
            // Публічне читання каталогу.
            Route::get('/', 'index')->name('index')->defaults('entity', $entity);
            Route::get('/{id}', 'show')->whereNumber('id')->name('show')->defaults('entity', $entity);

            // Зміна даних доступна лише автентифікованим користувачам.
            Route::middleware('auth')->group(function () use ($entity): void {
                Route::get('/create', 'create')->name('create')->defaults('entity', $entity);
                Route::post('/', 'store')->name('store')->defaults('entity', $entity);

                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit')->defaults('entity', $entity);
                Route::match(['put', 'patch'], '/{id}', 'update')->whereNumber('id')->name('update')->defaults('entity', $entity);
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy')->defaults('entity', $entity);
            });
        });
}
