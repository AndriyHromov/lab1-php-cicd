<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

/**
 * Агрегована звітність обчислюється в БД (SUM/COUNT/GROUP BY), а не в PHP.
 */
class InvoiceReportService
{
    /** @return array<string, mixed> */
    public function summary(): array
    {
        $totals = Invoice::query()
            ->selectRaw('COUNT(*) as invoices_count')
            ->selectRaw('COALESCE(SUM(total), 0) as total_amount')
            ->selectRaw('COALESCE(AVG(total), 0) as average_amount')
            ->first();

        $byStatus = Invoice::query()
            ->select('status', DB::raw('COUNT(*) as count'), DB::raw('COALESCE(SUM(total), 0) as amount'))
            ->groupBy('status')
            ->orderBy('status')
            ->get();

        $overdue = Invoice::query()
            ->where('status', 'overdue')
            ->orWhere(function ($query): void {
                $query->where('status', 'pending')
                    ->whereDate('due_date', '<', now()->toDateString());
            })
            ->count();

        return [
            'count' => (int) $totals->invoices_count,
            'total_amount' => round((float) $totals->total_amount, 2),
            'average_amount' => round((float) $totals->average_amount, 2),
            'by_status' => $byStatus,
            'overdue_count' => $overdue,
        ];
    }
}
