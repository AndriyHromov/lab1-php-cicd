<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Consumer;
use App\Models\Invoice;
use App\Models\Provider;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature-тести SSR-інтерфейсу на базі Blade: сторінки, форми,
 * валідація, CSRF-токен, збереження та флеш-повідомлення.
 */
class CatalogViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_navigation_built_with_route_helper(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Система оплати комунальних послуг')
            ->assertSee(route('ui.invoices.index'), false)
            ->assertSee(route('ui.accounts.create'), false);
    }

    public function test_index_page_displays_entities_with_eager_loaded_relations(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create([
            'period' => '2026-12',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('ui.invoices.index'))
            ->assertOk()
            ->assertSee('2026-12')
            ->assertSee('Додати новий запис')
            ->assertSee($invoice->account->number)
            ->assertSee($invoice->account->consumer->user->name);
    }

    public function test_create_form_contains_csrf_token_select_and_checkboxes(): void
    {
        $this->actingAs(User::factory()->create());

        $account = Account::factory()->create();
        $tariff = Tariff::factory()->for($account->provider)->create(['name' => 'Тариф ніч']);

        $this->get(route('ui.accounts.create'))
            ->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="consumer_id"', false)
            ->assertSee('name="provider_id"', false)
            ->assertSee('name="tariffs[]"', false)
            ->assertSee('Тариф ніч');
    }

    public function test_create_form_validates_input(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('ui.invoices.store'), [
            'period' => '',
            'issued_at' => 'not-a-date',
        ])->assertSessionHasErrors(['period', 'issued_at', 'account_id', 'due_date', 'total', 'status']);
    }

    public function test_store_creates_entity_and_redirects_with_flash_message(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $account = Account::factory()->create();

        $response = $this->post(route('ui.invoices.store'), [
            'account_id' => $account->id,
            'period' => '2026-12',
            'issued_at' => '2026-12-01',
            'due_date' => '2026-12-20',
            'total' => 486.35,
            'status' => 'pending',
        ]);

        $response->assertRedirect(route('ui.invoices.index'))
            ->assertSessionHas('success', 'Запис успішно створено!');

        $this->assertDatabaseHas('invoices', [
            'account_id' => $account->id,
            'user_id' => $user->id,
            'period' => '2026-12',
            'total' => 486.35,
        ]);

        $this->get(route('ui.invoices.index'))
            ->assertOk()
            ->assertSee('Запис успішно створено!');
    }

    public function test_edit_form_is_prefilled_from_database_and_preserves_relations(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create([
            'period' => '2026-10',
            'total' => 777.77,
            'status' => 'paid',
        ]);

        $this->actingAs($user)
            ->get(route('ui.invoices.edit', $invoice->id))
            ->assertOk()
            ->assertSee('value="2026-10"', false)
            ->assertSee('value="777.77"', false)
            ->assertSee('value="'.$invoice->account_id.'"', false)
            ->assertSee('name="_method"', false)
            ->assertSee('value="PUT"', false);
    }

    public function test_update_via_method_spoofing_syncs_many_to_many_and_flashes_success(): void
    {
        $this->actingAs(User::factory()->create());

        $consumer = Consumer::factory()->create();
        $provider = Provider::factory()->create();
        $first = Tariff::factory()->for($provider)->create();
        $second = Tariff::factory()->for($provider)->create();
        $third = Tariff::factory()->for($provider)->create();

        $account = Account::factory()->for($consumer)->for($provider)->create([
            'number' => 'ACC-UI-001',
        ]);
        $account->tariffs()->sync([$first->id]);

        $this->put(route('ui.accounts.update', $account->id), [
            'number' => 'ACC-UI-002',
            'consumer_id' => $consumer->id,
            'provider_id' => $provider->id,
            'address' => 'вул. Тестова, 1',
            'status' => 'active',
            'balance' => 100,
            'tariffs' => [$second->id, $third->id],
        ])
            ->assertRedirect(route('ui.accounts.index'))
            ->assertSessionHas('success', 'Запис успішно оновлено!');

        $this->assertDatabaseHas('accounts', ['id' => $account->id, 'number' => 'ACC-UI-002']);
        $this->assertDatabaseMissing('account_tariff', ['account_id' => $account->id, 'tariff_id' => $first->id]);
        $this->assertDatabaseCount('account_tariff', 2);
    }

    public function test_destroy_uses_csrf_protected_delete_form_and_flashes_success(): void
    {
        $user = User::factory()->create();
        $invoice = Invoice::factory()->for($user)->create();

        $this->actingAs($user);

        $this->get(route('ui.invoices.index'))
            ->assertOk()
            ->assertSee('name="_method"', false)
            ->assertSee('value="DELETE"', false);

        $this->delete(route('ui.invoices.destroy', $invoice->id))
            ->assertRedirect(route('ui.invoices.index'))
            ->assertSessionHas('success', 'Запис успішно видалено!');

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }
}
