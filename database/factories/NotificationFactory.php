<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'channel' => fake()->randomElement(['email', 'sms', 'push']),
            'subject' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'sent_at' => now(),
            'is_read' => fake()->boolean(40),
        ];
    }
}
