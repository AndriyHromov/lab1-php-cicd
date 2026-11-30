<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MeterReading>
 */
class MeterReadingFactory extends Factory
{
    protected $model = MeterReading::class;

    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-6 months', 'now');

        return [
            'meter_id' => Meter::factory(),
            'value' => fake()->randomFloat(3, 0, 5000),
            'reading_date' => $date->format('Y-m-d'),
            'period' => $date->format('Y-m'),
            'source' => 'consumer',
        ];
    }
}
