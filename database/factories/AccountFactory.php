<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\Consumer;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'number' => fake()->unique()->numerify('ACC-########'),
            'consumer_id' => Consumer::factory(),
            'provider_id' => Provider::factory(),
            'address' => fake()->address(),
            'status' => 'active',
            'balance' => fake()->randomFloat(2, -300, 800),
        ];
    }
}
