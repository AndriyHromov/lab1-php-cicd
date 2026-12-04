<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendInvoiceCreatedNotificationJob;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Єдина точка бізнес-логіки головної сутності Invoice.
 *
 * Використовується і Blade-контролером, і REST API — це усуває дублювання
 * валідації, транзакцій та розрахунків (DRY/SRP). Сервіс не знає про Request:
 * він приймає типізовані масиви та моделі Eloquent.
 */
class InvoiceService
{
    /** @var list<string> */
    public const RELATIONS = [
        'account.consumer.user',
        'lines.tariff',
        'payments',
    ];

    /** @var list<string> */
    private const FILLABLE = [
        'account_id', 'period', 'issued_at', 'due_date', 'status', 'total',
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginatedList(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Invoice::query()
            ->with(self::RELATIONS)
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['account_id'] ?? null, fn ($query, $value) => $query->where('account_id', (int) $value))
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getLegacyPaginatedList(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Invoice::query()
            ->with([
                'account:id,number,consumer_id,provider_id',
                'account.consumer:id,user_id,phone',
                'account.consumer.user:id,name,email',
                'lines.tariff:id,name,unit,service_type',
                'payments:id,invoice_id,amount,paid_at,method,status',
            ])
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when($filters['account_id'] ?? null, fn ($query, $value) => $query->where('account_id', (int) $value))
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function find(int $id): ?Invoice
    {
        return Invoice::query()->with(self::RELATIONS)->find($id);
    }

    /**
     * Атомарне створення рахунку разом із позиціями (1:M).
     * Черга запускається тільки після успішної фіксації транзакції.
     *
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data, ?User $author = null): Invoice
    {
        /** @var Invoice $invoice */
        $invoice = DB::transaction(function () use ($data, $author): Invoice {
            /** @var Invoice $invoice */
            $invoice = Invoice::create([
                'account_id' => $data['account_id'],
                'user_id' => $author?->id,
                'period' => $data['period'],
                'issued_at' => $data['issued_at'],
                'due_date' => $data['due_date'],
                'status' => $data['status'] ?? 'pending',
                'total' => 0,
            ]);

            $linesTotal = 0.0;

            foreach ($data['lines'] ?? [] as $line) {
                $amount = round((float) $line['quantity'] * (float) $line['unit_price'], 2);
                $linesTotal += $amount;

                $invoice->lines()->create([
                    'tariff_id' => $line['tariff_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'amount' => $line['amount'] ?? $amount,
                ]);
            }

            $invoice->update([
                'total' => round((float) ($data['total'] ?? $linesTotal), 2),
            ]);

            return $invoice;
        });

        $invoice->load(self::RELATIONS);
        SendInvoiceCreatedNotificationJob::dispatch($invoice);

        return $invoice;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateInvoice(Invoice $invoice, array $data): Invoice
    {
        /** @var Invoice $invoice */
        $invoice = DB::transaction(function () use ($invoice, $data): Invoice {
            $attributes = array_intersect_key($data, array_flip(self::FILLABLE));

            if ($attributes !== []) {
                $invoice->update($attributes);
            }

            return $invoice;
        });

        return $invoice->load(self::RELATIONS);
    }

    public function deleteInvoice(Invoice $invoice): void
    {
        DB::transaction(fn () => $invoice->delete());
    }

    /**
     * Чистий бізнес-метод: сума позицій рахунку (для Unit-тестів).
     *
     * @param  array<int, array{quantity: numeric, unit_price: numeric}>  $lines
     */
    public function calculateTotal(array $lines): float
    {
        $total = 0.0;

        foreach ($lines as $line) {
            $total += round((float) $line['quantity'] * (float) $line['unit_price'], 2);
        }

        return round($total, 2);
    }

    /**
     * Чистий бізнес-метод: сума зі знижкою та перевірка граничних умов.
     */
    public function calculateDiscountedTotal(float $total, float $discountPercent): float
    {
        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException('Відсоток знижки має бути в межах від 0 до 100.');
        }

        return round($total * (1 - $discountPercent / 100), 2);
    }
}
