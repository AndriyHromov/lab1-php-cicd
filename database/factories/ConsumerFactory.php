<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Consumer;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Consumer>
 */
class ConsumerFactory extends Factory
{
    protected $model = Consumer::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => fake()->numerify('+380#########'),
            'passport' => fake()->unique()->bothify('??######'),
            'address' => fake()->address(),
            'balance' => fake()->randomFloat(2, -500, 1200),
        ];
    }
}
