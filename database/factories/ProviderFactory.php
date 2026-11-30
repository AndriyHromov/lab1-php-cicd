<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Provider>
 */
class ProviderFactory extends Factory
{
    protected $model = Provider::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' Енерго',
            'edrpou' => fake()->unique()->numerify('########'),
            'bank_account' => 'UA'.fake()->numerify(str_repeat('#', 27)),
            'address' => fake()->address(),
        ];
    }
}
