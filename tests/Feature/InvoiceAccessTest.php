<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Формує валідне тіло запиту на створення рахунку.
     *
     * @return array<string, mixed>
     */
    private function payload(Account $account, Tariff $tariff): array
    {
        return [
            'account_id' => $account->id,
            'period' => '2026-11',
            'issued_at' => '2026-11-01',
            'due_date' => '2026-11-20',
            'status' => 'pending',
            'lines' => [
                [
                    'tariff_id' => $tariff->id,
                    'quantity' => 120,
                    'unit_price' => 4.32,
                ],
            ],
        ];
    }

    /**
     * Негативний сценарій: POST без заголовка X-Billing-Client блокується
     * middleware зі статусом 403 Forbidden.
     */
    public function test_request_without_client_header_is_blocked_by_middleware(): void
    {
        $account = Account::factory()->create();
        $tariff = Tariff::factory()->for($account->provider)->create();

        $response = $this->postJson('/invoices', $this->payload($account, $tariff));

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);

        $this->assertDatabaseCount('invoices', 0);
    }

    /**
     * Позитивний сценарій: POST із валідним заголовком доходить до контролера
     * (201 Created), middleware додає службовий заголовок, а Eloquent
     * зберігає рахунок і його позицію (зв'язок 1:M).
     */
    public function test_request_with_valid_header_passes_middleware(): void
    {
        $account = Account::factory()->create();
        $tariff = Tariff::factory()->for($account->provider)->create([
            'price_per_unit' => 4.32,
        ]);

        $response = $this->withHeaders([
            'X-Billing-Client' => 'AutomatedTestRunner',
        ])->postJson('/invoices', $this->payload($account, $tariff));

        $response->assertStatus(201)
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('data.account_id', $account->id)
            ->assertJsonPath('data.total', 518.4);

        $this->assertDatabaseHas('invoices', [
            'account_id' => $account->id,
            'period' => '2026-11',
            'total' => 518.4,
        ]);

        $this->assertDatabaseHas('invoice_lines', [
            'tariff_id' => $tariff->id,
            'quantity' => 120,
            'amount' => 518.4,
        ]);
    }

    /**
     * Успішний GET-запит конкретного рахунку повертає 200 OK разом зі
     * зв'язаними сутностями (жадібне завантаження).
     */
    public function test_invoice_can_be_retrieved_by_id(): void
    {
        $invoice = Invoice::factory()->create(['status' => 'pending']);

        $response = $this->getJson('/invoices/'.$invoice->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $invoice->id)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.account.id', $invoice->account_id);
    }

    /**
     * Запит неіснуючого рахунку повертає 404 Not Found.
     */
    public function test_missing_invoice_returns_not_found(): void
    {
        $response = $this->getJson('/invoices/999');

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
            ]);
    }
}
