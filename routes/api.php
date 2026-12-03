<?php

declare(strict_types=1);

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InvoiceApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 (Laravel Sanctum)
|--------------------------------------------------------------------------
| Читання рахунків доступне всім, зміна даних — лише з Bearer-токеном.
| Маршрути автоматично отримують префікс /api і middleware групи api.
*/

Route::prefix('v1')->group(function (): void {
    // Публічні маршрути автентифікації.
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // Публічне читання каталогу.
    Route::get('/invoices', [InvoiceApiController::class, 'index']);
    Route::get('/invoices/{invoice}', [InvoiceApiController::class, 'show'])->whereNumber('invoice');

    // Захищені маршрути (вимагають Bearer-токен Sanctum).
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::post('/invoices', [InvoiceApiController::class, 'store']);
        Route::match(['put', 'patch'], '/invoices/{invoice}', [InvoiceApiController::class, 'update'])
            ->whereNumber('invoice');
        Route::delete('/invoices/{invoice}', [InvoiceApiController::class, 'destroy'])
            ->whereNumber('invoice');
    });
});
