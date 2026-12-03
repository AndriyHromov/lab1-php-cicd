<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Контракт JSON-відповіді для рахунку.
 *
 * Повертаються лише потрібні клієнту поля; зв'язки включаються через
 * whenLoaded(), тому вони не спричиняють N+1 запитів і не потрапляють
 * у відповідь, якщо не були жадібно завантажені.
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'account_id' => $this->account_id,
            'owner_id' => $this->user_id,
            'period' => $this->period,
            'issued_at' => $this->issued_at?->toDateString(),
            'due_date' => $this->due_date?->toDateString(),
            'total' => (float) $this->total,
            'status' => $this->status,
            'account' => $this->whenLoaded('account', fn (): array => [
                'id' => $this->account->id,
                'number' => $this->account->number,
                'address' => $this->account->address,
                'consumer' => $this->account->relationLoaded('consumer') && $this->account->consumer !== null
                    ? [
                        'id' => $this->account->consumer->id,
                        'phone' => $this->account->consumer->phone,
                        'name' => optional($this->account->consumer->user)->name,
                    ]
                    : null,
            ]),
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($line): array => [
                'id' => $line->id,
                'tariff_id' => $line->tariff_id,
                'tariff' => $line->relationLoaded('tariff') ? optional($line->tariff)->name : null,
                'quantity' => (float) $line->quantity,
                'unit_price' => (float) $line->unit_price,
                'amount' => (float) $line->amount,
            ])),
            'payments' => $this->whenLoaded('payments', fn () => $this->payments->map(fn ($payment): array => [
                'id' => $payment->id,
                'amount' => (float) $payment->amount,
                'paid_at' => $payment->paid_at?->toISOString(),
                'method' => $payment->method,
                'status' => $payment->status,
            ])),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
