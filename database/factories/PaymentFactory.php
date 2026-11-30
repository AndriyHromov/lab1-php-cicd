<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'amount' => fake()->randomFloat(2, 50, 2500),
            'paid_at' => fake()->dateTimeBetween('-2 months', 'now'),
            'method' => fake()->randomElement(['card', 'cash', 'bank_transfer']),
            'transaction_id' => fake()->unique()->uuid(),
            'status' => 'success',
        ];
    }
}
