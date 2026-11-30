<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Тимчасове in-memory сховище рахунків за комунальні послуги.
 *
 * У лабораторній роботі №5 масив виконує роль Mock-сховища, щоб ізольовано
 * опанувати маршрутизацію, контролери та конвеєр Middleware. У лабораторній
 * роботі №6 його буде замінено на моделі Eloquent та міграції.
 */
final class InvoiceRepository
{
    /**
     * @var array<int, array<string, mixed>>
     */
    private array $invoices = [
        [
            'id' => 1,
            'account_id' => 'UA-771-001',
            'period' => '2026-09',
            'total' => 842.50,
            'status' => 'paid',
            'due_date' => '2026-10-20',
        ],
        [
            'id' => 2,
            'account_id' => 'UA-771-002',
            'period' => '2026-10',
            'total' => 486.35,
            'status' => 'pending',
            'due_date' => '2026-11-20',
        ],
        [
            'id' => 3,
            'account_id' => 'UA-771-003',
            'period' => '2026-10',
            'total' => 1215.80,
            'status' => 'overdue',
            'due_date' => '2026-11-15',
        ],
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(?string $status = null): array
    {
        if ($status === null) {
            return $this->invoices;
        }

        return array_values(array_filter(
            $this->invoices,
            static fn (array $invoice): bool => $invoice['status'] === $status
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        foreach ($this->invoices as $invoice) {
            if ($invoice['id'] === $id) {
                return $invoice;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function create(array $data): array
    {
        $nextId = $this->invoices === []
            ? 1
            : max(array_column($this->invoices, 'id')) + 1;

        $invoice = ['id' => $nextId] + $data;
        $this->invoices[] = $invoice;

        return $invoice;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public function update(int $id, array $data): ?array
    {
        foreach ($this->invoices as $index => $invoice) {
            if ($invoice['id'] === $id) {
                $this->invoices[$index] = array_merge($invoice, $data);

                return $this->invoices[$index];
            }
        }

        return null;
    }

    public function delete(int $id): bool
    {
        foreach ($this->invoices as $index => $invoice) {
            if ($invoice['id'] === $id) {
                unset($this->invoices[$index]);
                $this->invoices = array_values($this->invoices);

                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $byStatus = [];
        $totalAmount = 0.0;

        foreach ($this->invoices as $invoice) {
            $status = (string) $invoice['status'];
            $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;
            $totalAmount += (float) $invoice['total'];
        }

        return [
            'count' => count($this->invoices),
            'total_amount' => round($totalAmount, 2),
            'by_status' => $byStatus,
            'overdue_count' => $byStatus['overdue'] ?? 0,
        ];
    }
}
