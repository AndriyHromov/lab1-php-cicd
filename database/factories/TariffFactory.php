<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Provider;
use App\Models\Tariff;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tariff>
 */
class TariffFactory extends Factory
{
    protected $model = Tariff::class;

    public function definition(): array
    {
        $service = fake()->randomElement(['electricity', 'water', 'gas', 'heating', 'garbage']);

        return [
            'provider_id' => Provider::factory(),
            'name' => 'Тариф «'.ucfirst(fake()->word()).'»',
            'service_type' => $service,
            'price_per_unit' => fake()->randomFloat(2, 4, 120),
            'unit' => fake()->randomElement(['кВт·год', 'м³', 'Гкал', 'міс']),
            'effective_from' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'is_active' => true,
        ];
    }
}
