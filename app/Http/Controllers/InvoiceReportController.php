<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * Сервісний контролер зведеної звітності за рахунками.
 *
 * Після переходу на Eloquent агрегати обчислюються безпосередньо SQL-запитами
 * (SUM, COUNT, GROUP BY) замість перебору тимчасового масиву в пам'яті.
 */
class InvoiceReportController extends Controller
{
    /**
     * GET /reports/invoices — агрегований звіт за рахунками.
     */
    public function summary(): JsonResponse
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

        return response()->json([
            'status' => 'success',
            'generated_at' => now()->toIso8601String(),
            'data' => [
                'count' => (int) $totals->invoices_count,
                'total_amount' => round((float) $totals->total_amount, 2),
                'average_amount' => round((float) $totals->average_amount, 2),
                'by_status' => $byStatus,
                'overdue_count' => $overdue,
            ],
        ], 200);
    }
}
