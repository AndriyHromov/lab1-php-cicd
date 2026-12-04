<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceJsonRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * JSON-сумісність Лаб 5–6 (/invoices). Тонкий контролер: логіка — у сервісі.
 */
class LegacyInvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $accountId = $request->query('account_id');

        return response()->json([
            'status' => 'success',
            'data' => $this->invoiceService->getLegacyPaginatedList([
                'status' => is_string($status) && $status !== '' ? $status : null,
                'account_id' => $accountId,
            ]),
        ]);
    }

    public function store(StoreInvoiceJsonRequest $request): JsonResponse
    {
        $invoice = $this->invoiceService->createInvoice($request->validated());

        return response()->json([
            'status' => 'created',
            'data' => $invoice,
        ], 201);
    }

    public function show(string $invoice): JsonResponse
    {
        $model = $this->invoiceService->find((int) $invoice);

        if ($model === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'success',
            'data' => $model,
        ]);
    }

    public function update(UpdateInvoiceRequest $request, string $invoice): JsonResponse
    {
        $model = $this->invoiceService->find((int) $invoice);

        if ($model === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'updated',
            'data' => $this->invoiceService->updateInvoice($model, $request->validated()),
        ]);
    }

    public function destroy(string $invoice): JsonResponse
    {
        $model = $this->invoiceService->find((int) $invoice);

        if ($model === null) {
            return $this->notFound();
        }

        $this->invoiceService->deleteInvoice($model);

        return response()->json([
            'status' => 'deleted',
            'id' => (int) $invoice,
        ]);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Рахунок із вказаним ID не знайдено.',
        ], 404);
    }
}
