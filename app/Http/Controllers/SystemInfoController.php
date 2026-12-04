<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Invokable-контролер діагностичної інформації замість closure-маршруту.
 */
class SystemInfoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'application' => config('app.name'),
            'laravel' => app()->version(),
            'php' => PHP_VERSION,
            'domain' => 'Система оплати комунальних послуг',
        ]);
    }
}
