<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\Tariff;
use Illuminate\Http\JsonResponse;

/**
 * Довідниковий контролер каталогу послуг.
 *
 * Демонструє жадібне завантаження зв'язків 1:M:
 *  - GET /catalog/providers — постачальники разом із тарифами;
 *  - GET /catalog/tariffs   — тарифи разом із постачальниками;
 *  - GET /catalog/providers/{provider} — один постачальник із тарифами
 *    та кількістю обслуговуваних особових рахунків.
 */
class CatalogController extends Controller
{
    /**
     * GET /catalog/providers — каталог постачальників із тарифами.
     */
    public function providers(): JsonResponse
    {
        $providers = Provider::query()
            ->with(['tariffs' => fn ($query) => $query->orderBy('service_type')])
            ->withCount('accounts', 'tariffs')
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $providers,
        ], 200);
    }

    /**
     * GET /catalog/providers/{provider} — деталі постачальника.
     */
    public function provider(Provider $provider): JsonResponse
    {
        $provider->load([
            'tariffs' => fn ($query) => $query->orderBy('service_type'),
            'accounts.consumer.user',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $provider,
        ], 200);
    }

    /**
     * GET /catalog/tariffs — каталог тарифів із постачальниками.
     */
    public function tariffs(): JsonResponse
    {
        $tariffs = Tariff::query()
            ->with('provider:id,name,edrpou')
            ->withCount('accounts', 'invoiceLines')
            ->orderBy('service_type')
            ->orderBy('name')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $tariffs,
        ], 200);
    }
}
