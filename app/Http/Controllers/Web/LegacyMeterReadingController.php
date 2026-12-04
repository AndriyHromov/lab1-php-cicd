<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\MeterReading\StoreMeterReadingRequest;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Services\MeterReadingService;
use Illuminate\Http\JsonResponse;

/**
 * Вкладені покажчики лічильника зі scoped Route Model Binding.
 */
class LegacyMeterReadingController extends Controller
{
    public function __construct(
        private readonly MeterReadingService $meterReadingService,
    ) {}

    public function index(Meter $meter): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $this->meterReadingService->history($meter),
        ]);
    }

    public function store(StoreMeterReadingRequest $request, Meter $meter): JsonResponse
    {
        return response()->json([
            'status' => 'created',
            'data' => $this->meterReadingService->create($meter, $request->validated()),
        ], 201);
    }

    public function show(Meter $meter, string $reading): JsonResponse
    {
        $model = $this->meterReadingService->find($meter, $this->resolveReading($meter, $reading));

        if ($model === null) {
            return $this->notFound();
        }

        return response()->json([
            'status' => 'success',
            'data' => $model,
        ]);
    }

    public function destroy(Meter $meter, string $reading): JsonResponse
    {
        $model = $this->meterReadingService->find($meter, $this->resolveReading($meter, $reading));

        if ($model === null) {
            return $this->notFound();
        }

        $this->meterReadingService->delete($model);

        return response()->json([
            'status' => 'deleted',
            'id' => $model->id,
        ]);
    }

    private function resolveReading(Meter $meter, string $reading): MeterReading
    {
        return $meter->readings()->findOrFail((int) $reading);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Показник не належить вказаному лічильнику.',
        ], 404);
    }
}
