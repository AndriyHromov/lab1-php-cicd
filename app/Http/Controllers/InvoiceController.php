<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\InvoiceRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ресурсний контролер головної сутності предметної галузі — рахунку
 * за комунальні послуги (Invoice з діаграми класів лабораторної роботи №2).
 */
class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceRepository $invoices
    ) {}

    /**
     * GET /invoices — перелік рахунків у форматі JSON.
     * Необов'язковий query-параметр status виконує декларативну фільтрацію.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $status = is_string($status) && $status !== '' ? $status : null;

        $items = $this->invoices->all($status);

        return response()->json([
            'status' => 'success',
            'count' => count($items),
            'data' => $items,
        ], 200);
    }

    /**
     * GET /invoices/create — довідка про обов'язкові поля для створення.
     * HTML-форму буде додано в лабораторній роботі №7.
     */
    public function create(): JsonResponse
    {
        return response()->json([
            'status' => 'info',
            'message' => 'Надішліть POST /invoices із заголовком X-Billing-Client.',
            'required_fields' => [
                'account_id' => 'string, 5–32 символи',
                'period' => 'string у форматі YYYY-MM',
                'total' => 'numeric, не менше 0',
                'status' => 'pending | paid | overdue',
                'due_date' => 'date у форматі YYYY-MM-DD',
            ],
        ], 200);
    }

    /**
     * POST /invoices — створення рахунку з декларативною валідацією полів.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'string', 'min:5', 'max:32'],
            'period' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'total' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'status' => ['required', 'string', 'in:pending,paid,overdue'],
            'due_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $invoice = $this->invoices->create([
            'account_id' => $validated['account_id'],
            'period' => $validated['period'],
            'total' => (float) $validated['total'],
            'status' => $validated['status'],
            'due_date' => $validated['due_date'],
        ]);

        return response()->json([
            'status' => 'created',
            'data' => $invoice,
        ], 201);
    }

    /**
     * GET /invoices/{id} — перегляд конкретного рахунку.
     */
    public function show(string $id): JsonResponse
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $invoice,
        ], 200);
    }

    /**
     * GET /invoices/{id}/edit — довідка про редаговані поля рахунку.
     */
    public function edit(string $id): JsonResponse
    {
        $invoice = $this->invoices->find((int) $id);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'info',
            'data' => $invoice,
            'message' => 'Надішліть PUT/PATCH /invoices/'.$id.' для оновлення рахунку.',
        ], 200);
    }

    /**
     * PUT/PATCH /invoices/{id} — оновлення рахунку.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['sometimes', 'string', 'min:5', 'max:32'],
            'period' => ['sometimes', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'total' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
            'status' => ['sometimes', 'string', 'in:pending,paid,overdue'],
            'due_date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $invoice = $this->invoices->update((int) $id, $validated);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'updated',
            'data' => $invoice,
        ], 200);
    }

    /**
     * DELETE /invoices/{id} — видалення рахунку.
     */
    public function destroy(string $id): JsonResponse
    {
        if (! $this->invoices->delete((int) $id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із зазначеним ідентифікатором не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'deleted',
            'id' => (int) $id,
        ], 200);
    }
}
