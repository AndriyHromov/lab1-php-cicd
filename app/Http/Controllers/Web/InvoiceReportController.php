<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\InvoiceReportService;
use Illuminate\Http\JsonResponse;

class InvoiceReportController extends Controller
{
    public function __construct(
        private readonly InvoiceReportService $reportService,
    ) {}

    public function summary(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'generated_at' => now()->toIso8601String(),
            'data' => $this->reportService->summary(),
        ]);
    }
}
