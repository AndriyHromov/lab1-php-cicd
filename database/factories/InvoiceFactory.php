<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Account;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'account_id' => Account::factory(),
            'period' => fake()->date('Y-m'),
            'issued_at' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
            'due_date' => fake()->dateTimeBetween('now', '+1 month')->format('Y-m-d'),
            'total' => fake()->randomFloat(2, 100, 3000),
            'status' => fake()->randomElement(['pending', 'paid', 'overdue']),
        ];
    }
}
