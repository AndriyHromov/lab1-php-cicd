<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendInvoiceCreatedNotificationJob;
use App\Models\Account;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Feature-тести рефакторингу: транзакційне збереження зв'язків 1:M,
 * постановка Job у чергу та ідентичність стану БД для Web і API.
 */
class InvoiceCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_invoice_with_lines_and_job_is_queued(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $account = Account::factory()->create();
        $tariff = Tariff::factory()->for($account->provider)->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/invoices', [
            'account_id' => $account->id,
            'period' => '2026-12',
            'issued_at' => '2026-12-01',
            'due_date' => '2026-12-20',
            'status' => 'pending',
            'total' => 486.35,
            'lines' => [
                ['tariff_id' => $tariff->id, 'quantity' => 120, 'unit_price' => 4.32],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.owner_id', $user->id)
            ->assertJsonPath('data.total', 486.35);

        $this->assertDatabaseHas('invoices', [
            'account_id' => $account->id,
            'user_id' => $user->id,
            'period' => '2026-12',
        ]);
        $this->assertDatabaseCount('invoice_lines', 1);
        Queue::assertPushed(SendInvoiceCreatedNotificationJob::class, 1);
    }

    public function test_web_and_api_controllers_produce_identical_database_state(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $account = Account::factory()->create();

        // 1. Створення через сесійний Web-контролер ( єдиний InvoiceService ).
        $this->actingAs($user)->post(route('ui.invoices.store'), [
            'account_id' => $account->id,
            'period' => '2026-10',
            'issued_at' => '2026-10-01',
            'due_date' => '2026-10-20',
            'total' => 500.00,
            'status' => 'pending',
        ])->assertRedirect(route('ui.invoices.index'));

        // 2. Створення через REST API з Bearer-токеном Sanctum.
        Sanctum::actingAs($user);
        $this->postJson('/api/v1/invoices', [
            'account_id' => $account->id,
            'period' => '2026-11',
            'issued_at' => '2026-11-01',
            'due_date' => '2026-11-20',
            'total' => 750.00,
            'status' => 'pending',
        ])->assertCreated();

        $this->assertDatabaseCount('invoices', 2);
        $this->assertDatabaseHas('invoices', ['period' => '2026-10', 'user_id' => $user->id, 'total' => 500]);
        $this->assertDatabaseHas('invoices', ['period' => '2026-11', 'user_id' => $user->id, 'total' => 750]);
        Queue::assertPushed(SendInvoiceCreatedNotificationJob::class, 2);
    }
}
