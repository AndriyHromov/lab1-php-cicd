<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;

/**
 * Довідники каталогу послуг: факт завантаження 1:M — у сервісі.
 */
class CatalogController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalogService,
    ) {}

    public function providers(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->catalogService->providers(),
        ]);
    }

    public function provider(Provider $provider): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->catalogService->provider($provider),
        ]);
    }

    public function tariffs(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->catalogService->tariffs(),
        ]);
    }
}
