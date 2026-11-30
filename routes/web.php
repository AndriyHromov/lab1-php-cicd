<?php

declare(strict_types=1);

use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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
