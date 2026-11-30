<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Контролер показників лічильників.
 *
 * Демонструє зв'язок 1:M між лічильником і його показниками:
 *  - GET  /meters/{meter}/readings — показники конкретного лічильника;
 *  - POST /meters/{meter}/readings — внесення показника через зв'язок
 *    $meter->readings()->create(), без ручного заповнення meter_id.
 */
class MeterReadingController extends Controller
{
    /**
     * GET /meters/{meter}/readings — історія показників лічильника.
     */
    public function index(Meter $meter): JsonResponse
    {
        $meter->load(['account.consumer.user', 'account.provider']);

        $readings = $meter->readings()
            ->orderByDesc('period')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'meter' => $meter,
                'readings' => $readings,
            ],
        ], 200);
    }

    /**
     * POST /meters/{meter}/readings — внесення показника за період.
     */
    public function store(Request $request, Meter $meter): JsonResponse
    {
        $validated = $request->validate([
            'value' => ['required', 'numeric', 'min:0'],
            'reading_date' => ['required', 'date_format:Y-m-d'],
            'period' => [
                'required',
                'string',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                Rule::unique('meter_readings', 'period')
                    ->where(fn ($query) => $query->where('meter_id', $meter->id)),
            ],
            'source' => ['sometimes', 'string', 'in:consumer,operator'],
        ]);

        // Створення через зв'язок 1:M — Eloquent сам заповнює meter_id.
        /** @var MeterReading $reading */
        $reading = $meter->readings()->create([
            'value' => $validated['value'],
            'reading_date' => $validated['reading_date'],
            'period' => $validated['period'],
            'source' => $validated['source'] ?? 'consumer',
        ]);

        return response()->json([
            'status' => 'created',
            'data' => $reading,
        ], 201);
    }

    /**
     * GET /meters/{meter}/readings/{reading} — перегляд одного показника.
     */
    public function show(Meter $meter, MeterReading $reading): JsonResponse
    {
        if ($reading->meter_id !== $meter->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Показник не належить вказаному лічильнику.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $reading,
        ], 200);
    }

    /**
     * DELETE /meters/{meter}/readings/{reading} — видалення показника.
     */
    public function destroy(Meter $meter, MeterReading $reading): JsonResponse
    {
        if ($reading->meter_id !== $meter->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Показник не належить вказаному лічильнику.',
            ], 404);
        }

        $reading->delete();

        return response()->json([
            'status' => 'deleted',
            'id' => $reading->id,
        ], 200);
    }
}
