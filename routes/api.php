<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\HealthCheckController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 (Laravel Sanctum)
|--------------------------------------------------------------------------
| apiResource дає лише JSON-методи (без create/edit), Route Model Binding
| використовує неявну прив'язку {invoice}, усі обробники — класи-контролери.
*/
Route::get('/health', HealthCheckController::class)->name('api.health');

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    // Публічне читання каталогу.
    Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);

    // Зміна даних вимагає Bearer-токен Sanctum.
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::apiResource('invoices', InvoiceController::class)->except(['index', 'show']);
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
