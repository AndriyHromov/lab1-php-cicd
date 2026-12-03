<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Consumer;
use App\Models\Invoice;
use App\Models\Meter;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Provider;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    /**
     * Заповнює базу демонстраційними даними предметної галузі
     * «Система оплати комунальних послуг».
     */
    public function run(): void
    {
        // 1. Постачальники послуг та їхні тарифи (1:M).
        $providers = Provider::factory()->count(5)->create();

        $providers->each(function (Provider $provider): void {
            Tariff::factory()->count(3)->for($provider)->create();
        });

        $tariffs = Tariff::query()->get();

        // 1.1. Демонстраційні облікові записи для перевірки автентифікації
        // та розмежування прав (пароль у відкритому вигляді хешується cast'ом).
        $owner = User::factory()->create([
            'name' => 'Власник рахунків',
            'email' => 'owner@example.com',
            'password' => 'password123',
        ]);

        $viewer = User::factory()->create([
            'name' => 'Другий користувач',
            'email' => 'viewer@example.com',
            'password' => 'password123',
        ]);

        // 2. Споживачі з особовими рахунками, лічильниками та нарахуваннями.
        Consumer::factory()
            ->count(10)
            ->create()
            ->each(function (Consumer $consumer) use ($providers, $owner, $viewer): void {
                /** @var Collection<int, Account> $accounts */
                $accounts = Account::factory()
                    ->count(2)
                    ->for($consumer)
                    ->for($providers->random())
                    ->create();

                $accounts->each(function (Account $account) use ($owner, $viewer): void {
                    // 3. Підключення тарифів через проміжну таблицю (M:M).
                    /** @var Collection<int, Tariff> $accountTariffs */
                    $accountTariffs = $account->provider->tariffs()->inRandomOrder()->take(2)->get();
                    $account->tariffs()->sync($accountTariffs->pluck('id'));

                    // 4. Лічильники та їхні показники (1:M, 1:M).
                    /** @var Collection<int, Meter> $meters */
                    $meters = Meter::factory()->count(2)->for($account)->create();

                    $meters->each(function (Meter $meter): void {
                        for ($month = 0; $month < 6; $month++) {
                            $date = now()->startOfMonth()->subMonths($month);

                            $meter->readings()->create([
                                'value' => 1000 + ($meter->id * 37) + (5 - $month) * 24,
                                'reading_date' => $date->copy()->addDays(3)->format('Y-m-d'),
                                'period' => $date->format('Y-m'),
                                'source' => $month % 2 === 0 ? 'consumer' : 'operator',
                            ]);
                        }
                    });

                    // 5. Нарахування за три розрахункові періоди (1:M).
                    for ($month = 0; $month < 3; $month++) {
                        $date = now()->startOfMonth()->subMonths($month);

                        /** @var Invoice $invoice */
                        $invoice = Invoice::factory()->for($account)->create([
                            'user_id' => $account->id % 2 === 0 ? $owner->id : $viewer->id,
                            'period' => $date->format('Y-m'),
                            'issued_at' => $date->copy()->startOfMonth()->format('Y-m-d'),
                            'due_date' => $date->copy()->startOfMonth()->addDays(20)->format('Y-m-d'),
                            'total' => 0,
                            'status' => $month === 0 ? 'pending' : 'paid',
                        ]);

                        $total = 0.0;

                        foreach ($account->tariffs as $tariff) {
                            $quantity = fake()->randomFloat(2, 5, 180);
                            $unitPrice = (float) $tariff->price_per_unit;
                            $amount = round($quantity * $unitPrice, 2);

                            $invoice->lines()->create([
                                'tariff_id' => $tariff->id,
                                'quantity' => $quantity,
                                'unit_price' => $unitPrice,
                                'amount' => $amount,
                            ]);

                            $total += $amount;
                        }

                        $invoice->update(['total' => round($total, 2)]);

                        if ($month > 0) {
                            Payment::factory()->for($invoice)->create([
                                'amount' => round($total, 2),
                                'paid_at' => $invoice->due_date->copy()->subDays(2),
                            ]);
                        }
                    }
                });
            });

        // 6. Повідомлення для частини користувачів (1:M).
        Consumer::query()
            ->with('user')
            ->inRandomOrder()
            ->take(5)
            ->get()
            ->each(function (Consumer $consumer): void {
                Notification::factory()->count(2)->for($consumer->user)->create();
            });

        // 7. Службовий користувач для ручних перевірок.
        Consumer::factory()->create([
            'user_id' => User::factory()->create([
                'name' => 'Тестовий споживач',
                'email' => 'consumer@example.com',
            ])->id,
            'phone' => '+380501112233',
        ]);

        $this->command?->info(sprintf(
            'Seeded: %d providers, %d tariffs, %d consumers, %d accounts.',
            Provider::count(),
            $tariffs->count(),
            Consumer::count(),
            Account::count(),
        ));

        $this->command?->info('Demo users: owner@example.com / viewer@example.com (password: password123)');
    }
}
