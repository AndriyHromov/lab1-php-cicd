<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature-тести захисту REST API /api/v1:
 * Bearer-токени Sanctum, InvoicePolicy, API Resources і валідація.
 */
class InvoiceApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_list_is_public(): void
    {
        Invoice::factory()->count(2)->create();

        $this->getJson('/api/v1/invoices')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'account_id', 'owner_id', 'period', 'total', 'status'],
                ],
            ]);
    }

    public function test_guest_cannot_create_invoice(): void
    {
        $account = Account::factory()->create();

        $this->postJson('/api/v1/invoices', $this->payload($account))
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_invoice_and_becomes_owner(): void
    {
        $user = User::factory()->create();
        $account = Account::factory()->create();

        $response = $this->withToken($user->createToken('test')->plainTextToken)
            ->postJson('/api/v1/invoices', $this->payload($account))
            ->assertCreated()
            ->assertJsonPath('data.owner_id', $user->id)
            ->assertJsonPath('data.account.id', $account->id);

        $invoiceId = $response->json('data.id');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoiceId,
            'account_id' => $account->id,
            'user_id' => $user->id,
        ]);
    }

    public function test_owner_can_update_invoice(): void
    {
        $owner = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->withToken($owner->createToken('test')->plainTextToken)
            ->putJson("/api/v1/invoices/{$invoice->id}", $this->payload($invoice->account, [
                'period' => $invoice->period,
                'total' => 999.99,
                'status' => 'paid',
            ]))
            ->assertOk()
            ->assertJsonPath('data.total', 999.99)
            ->assertJsonPath('data.status', 'paid');

        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'total' => 999.99,
            'status' => 'paid',
        ]);
    }

    public function test_user_cannot_update_foreign_invoice(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->withToken($intruder->createToken('test')->plainTextToken)
            ->putJson("/api/v1/invoices/{$invoice->id}", $this->payload($invoice->account, [
                'period' => $invoice->period,
                'total' => 1.00,
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id, 'total' => 1.00]);
    }

    public function test_user_cannot_delete_foreign_invoice(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->withToken($intruder->createToken('test')->plainTextToken)
            ->deleteJson("/api/v1/invoices/{$invoice->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $invoice->id]);
    }

    public function test_owner_can_delete_invoice(): void
    {
        $owner = User::factory()->create();
        $invoice = Invoice::factory()->for($owner)->create();

        $this->withToken($owner->createToken('test')->plainTextToken)
            ->deleteJson("/api/v1/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Рахунок успішно видалено.');

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
    }

    public function test_invalid_payload_returns_validation_errors(): void
    {
        $user = User::factory()->create();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->postJson('/api/v1/invoices', [
                'account_id' => 999999,
                'period' => 'not-a-period',
                'issued_at' => 'not-a-date',
                'due_date' => '2000-01-01',
                'total' => -5,
                'status' => 'unknown',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'account_id',
                'period',
                'issued_at',
                'due_date',
                'total',
                'status',
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Account $account, array $overrides = []): array
    {
        return array_merge([
            'account_id' => $account->id,
            'period' => '2026-12',
            'issued_at' => '2026-12-01',
            'due_date' => '2026-12-20',
            'total' => 486.35,
            'status' => 'pending',
        ], $overrides);
    }
}
