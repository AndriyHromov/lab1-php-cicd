<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Фонове завдання, яке виконується після фіксації транзакції створення рахунку.
 *
 * Винесення сповіщення в чергу зменшує час відповіді HTTP-запиту: клієнт
 * отримує 201/redirect, а логіка сповіщення виконується окремым воркером.
 */
class SendInvoiceCreatedNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public readonly Invoice $invoice,
    ) {}

    public function handle(): void
    {
        Log::info('Створено рахунок', [
            'invoice_id' => $this->invoice->id,
            'account_id' => $this->invoice->account_id,
            'period' => $this->invoice->period,
        ]);
    }
}
