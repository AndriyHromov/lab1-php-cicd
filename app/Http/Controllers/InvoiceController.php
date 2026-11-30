<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Ресурсний контролер головної сутності предметної галузі — рахунку Invoice.
 *
 * Усі операції переведено на Eloquent ORM. Для запобігання проблемі N+1
 * зв'язані сутності завантажуються жадібно через with(). Позиції рахунку
 * створюються через зв'язок 1:M, а загальна сума розраховується на сервері.
 */
class InvoiceController extends Controller
{
    /**
     * GET /invoices — перелік рахунків із жадібним завантаженням зв'язків.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $status = is_string($status) && $status !== '' ? $status : null;

        $accountId = $request->query('account_id');

        $invoices = Invoice::query()
            ->with([
                'account:id,number,consumer_id,provider_id',
                'account.consumer:id,user_id,phone',
                'account.consumer.user:id,name,email',
                'lines.tariff:id,name,unit,service_type',
                'payments:id,invoice_id,amount,paid_at,method,status',
            ])
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->when($accountId, fn ($query, $value) => $query->where('account_id', (int) $value))
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $invoices,
        ], 200);
    }

    /**
     * POST /invoices — створення рахунку разом із позиціями (зв'язок 1:M).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'period' => [
                'required',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                Rule::unique('invoices', 'period')
                    ->where(fn ($query) => $query->where('account_id', (int) $request->input('account_id'))),
            ],
            'issued_at' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'status' => ['sometimes', 'string', 'in:pending,paid,overdue'],
            'total' => ['sometimes', 'numeric', 'min:0'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.tariff_id' => ['required', 'integer', 'exists:tariffs,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        /** @var Invoice $invoice */
        $invoice = DB::transaction(function () use ($validated): Invoice {
            $invoice = Invoice::create([
                'account_id' => $validated['account_id'],
                'period' => $validated['period'],
                'issued_at' => $validated['issued_at'],
                'due_date' => $validated['due_date'],
                'status' => $validated['status'] ?? 'pending',
                'total' => 0,
            ]);

            $total = 0.0;

            foreach ($validated['lines'] as $line) {
                $amount = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                $total += $amount;

                $invoice->lines()->create([
                    'tariff_id' => $line['tariff_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'amount' => $amount,
                ]);
            }

            $invoice->update([
                'total' => round((float) ($validated['total'] ?? $total), 2),
            ]);

            return $invoice;
        });

        $invoice->load(['account.consumer.user', 'lines.tariff', 'payments']);

        return response()->json([
            'status' => 'created',
            'data' => $invoice,
        ], 201);
    }

    /**
     * GET /invoices/{id} — перегляд рахунку зі зв'язками.
     */
    public function show(string $id): JsonResponse
    {
        $invoice = Invoice::with([
            'account.consumer.user',
            'lines.tariff',
            'payments',
        ])->find((int) $id);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $invoice,
        ], 200);
    }

    /**
     * PUT/PATCH /invoices/{id} — часткове оновлення рахунку.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $invoice = Invoice::find((int) $id);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        $validated = $request->validate([
            'period' => [
                'sometimes',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                Rule::unique('invoices', 'period')
                    ->where(fn ($query) => $query->where('account_id', $invoice->account_id))
                    ->ignore($invoice->id),
            ],
            'issued_at' => ['sometimes', 'date_format:Y-m-d'],
            'due_date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:issued_at'],
            'status' => ['sometimes', 'string', 'in:pending,paid,overdue'],
            'total' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $invoice->update($validated);
        $invoice->load(['account.consumer.user', 'lines.tariff', 'payments']);

        return response()->json([
            'status' => 'updated',
            'data' => $invoice,
        ], 200);
    }

    /**
     * DELETE /invoices/{id} — видалення рахунку (позиції та платежі
     * видаляються каскадно на рівні зовнішніх ключів).
     */
    public function destroy(string $id): JsonResponse
    {
        $invoice = Invoice::find((int) $id);

        if ($invoice === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Рахунок із вказаним ID не знайдено.',
            ], 404);
        }

        $invoice->delete();

        return response()->json([
            'status' => 'deleted',
            'id' => (int) $id,
        ], 200);
    }
}
