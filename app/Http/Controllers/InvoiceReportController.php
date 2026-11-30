<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Repositories\InvoiceRepository;
use Illuminate\Http\JsonResponse;

/**
 * Сервісний контролер для додаткових операцій предметної галузі —
 * зведеної звітності за рахунками (суми, статуси, прострочення).
 */
class InvoiceReportController extends Controller
{
    public function __construct(
        private readonly InvoiceRepository $invoices
    ) {}

    /**
     * GET /reports/invoices — агрегований звіт за рахунками.
     */
    public function summary(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'generated_at' => now()->toIso8601String(),
            'data' => $this->invoices->summary(),
        ], 200);
    }
}
