<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\Meter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meter>
 */
class MeterFactory extends Factory
{
    protected $model = Meter::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'serial_number' => fake()->unique()->bothify('MTR-####-????'),
            'type' => fake()->randomElement(['electricity', 'water', 'gas']),
            'installed_at' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'is_active' => true,
        ];
    }
}
