<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Consumer;
use App\Models\Provider;
use App\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTariffSyncTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Перевіряє створення особового рахунку та початкове наповнення
     * проміжної таблиці account_tariff зв'язку M:M.
     */
    public function test_account_store_syncs_tariffs_in_pivot_table(): void
    {
        $consumer = Consumer::factory()->create();
        $provider = Provider::factory()->create();
        $first = Tariff::factory()->for($provider)->create();
        $second = Tariff::factory()->for($provider)->create();

        $response = $this->withHeaders([
            'X-Billing-Client' => 'AutomatedTestRunner',
        ])->postJson('/accounts', [
            'number' => 'ACC-TEST-001',
            'consumer_id' => $consumer->id,
            'provider_id' => $provider->id,
            'address' => 'м. Київ, вул. Тестова, 1',
            'tariffs' => [$first->id, $second->id],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.number', 'ACC-TEST-001')
            ->assertJsonCount(2, 'data.tariffs');

        $accountId = $response->json('data.id');

        $this->assertDatabaseHas('account_tariff', [
            'account_id' => $accountId,
            'tariff_id' => $first->id,
        ]);

        $this->assertDatabaseHas('account_tariff', [
            'account_id' => $accountId,
            'tariff_id' => $second->id,
        ]);
    }

    /**
     * Перевіряє, що sync() під час оновлення видаляє зайві зв'язки
     * та додає нові, не створюючи дублікатів.
     */
    public function test_account_update_sync_removes_old_and_adds_new_tariffs(): void
    {
        $consumer = Consumer::factory()->create();
        $provider = Provider::factory()->create();
        $first = Tariff::factory()->for($provider)->create();
        $second = Tariff::factory()->for($provider)->create();
        $third = Tariff::factory()->for($provider)->create();

        $account = $consumer->accounts()->create([
            'number' => 'ACC-TEST-002',
            'provider_id' => $provider->id,
            'address' => 'м. Львів, вул. Тестова, 2',
        ]);

        $account->tariffs()->sync([$first->id, $second->id]);

        $response = $this->patchJson('/accounts/'.$account->id, [
            'tariffs' => [$second->id, $third->id],
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'updated')
            ->assertJsonCount(2, 'data.tariffs');

        $this->assertDatabaseMissing('account_tariff', [
            'account_id' => $account->id,
            'tariff_id' => $first->id,
        ]);

        $this->assertDatabaseHas('account_tariff', [
            'account_id' => $account->id,
            'tariff_id' => $third->id,
        ]);

        $this->assertDatabaseCount('account_tariff', 2);
    }

    /**
     * Перевіряє двонаправлений доступ до зв'язку M:M:
     * Account->tariffs та Tariff->accounts.
     */
    public function test_many_to_many_relation_is_bidirectional(): void
    {
        $provider = Provider::factory()->create();
        $tariff = Tariff::factory()->for($provider)->create();
        $account = Account::factory()->for($provider)->create();

        $account->tariffs()->attach($tariff->id);

        $this->assertTrue($account->fresh()->tariffs->contains($tariff));
        $this->assertTrue($tariff->fresh()->accounts->contains($account));
    }
}
