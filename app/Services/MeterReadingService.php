<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Бізнес-логіка показників лічильника (вкладенний ресурс 1:M).
 */
class MeterReadingService
{
    /** @return array{meter: Meter, readings: Collection<int, MeterReading>} */
    public function history(Meter $meter): array
    {
        $meter->load(['account.consumer.user', 'account.provider']);

        return [
            'meter' => $meter,
            'readings' => $meter->readings()
                ->orderByDesc('period')
                ->orderByDesc('id')
                ->get(),
        ];
    }

    public function find(Meter $meter, MeterReading $reading): ?MeterReading
    {
        return $reading->meter_id === $meter->id ? $reading : null;
    }

    /** @param array<string, mixed> $data */
    public function create(Meter $meter, array $data): MeterReading
    {
        /** @var MeterReading $reading */
        $reading = DB::transaction(function () use ($meter, $data): MeterReading {
            return $meter->readings()->create([
                'value' => $data['value'],
                'reading_date' => $data['reading_date'],
                'period' => $data['period'],
                'source' => $data['source'] ?? 'consumer',
            ]);
        });

        return $reading;
    }

    public function delete(MeterReading $reading): void
    {
        DB::transaction(fn () => $reading->delete());
    }
}
