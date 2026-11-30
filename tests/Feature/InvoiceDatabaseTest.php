<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Payment;
use App\Models\Tariff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceDatabaseTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Перевіряє жадібне завантаження зв'язків Invoice -> Account -> Consumer
     * та Invoice -> InvoiceLine -> Tariff, Invoice -> Payment.
     */
    public function test_invoice_relationships_are_eager_loaded(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceLine::factory()->count(2)->for($invoice)->create();
        Payment::factory()->for($invoice)->create();

        $fresh = Invoice::query()
            ->with(['account.consumer.user', 'lines.tariff', 'payments'])
            ->findOrFail($invoice->id);

        $this->assertTrue($fresh->relationLoaded('account'));
        $this->assertTrue($fresh->account->relationLoaded('consumer'));
        $this->assertTrue($fresh->account->consumer->relationLoaded('user'));
        $this->assertTrue($fresh->relationLoaded('lines'));
        $this->assertTrue($fresh->relationLoaded('payments'));

        $this->assertCount(2, $fresh->lines);
        $this->assertCount(1, $fresh->payments);
        $this->assertInstanceOf(Tariff::class, $fresh->lines->first()->tariff);
    }

    /**
     * Перевіряє каскадне видалення позицій і платежів разом із рахунком
     * на рівні зовнішніх ключів бази даних.
     */
    public function test_deleting_invoice_cascades_lines_and_payments(): void
    {
        $invoice = Invoice::factory()->create();
        $line = InvoiceLine::factory()->for($invoice)->create();
        $payment = Payment::factory()->for($invoice)->create();

        $response = $this->deleteJson('/invoices/'.$invoice->id);

        $response->assertOk()->assertJsonPath('status', 'deleted');

        $this->assertDatabaseMissing('invoices', ['id' => $invoice->id]);
        $this->assertDatabaseMissing('invoice_lines', ['id' => $line->id]);
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }

    /**
     * Перевіряє унікальність рахунку за парою (account_id, period):
     * повторне нарахування за той самий період відхиляється (422).
     */
    public function test_duplicate_period_for_same_account_is_rejected(): void
    {
        $account = Account::factory()->create();
        $tariff = Tariff::factory()->for($account->provider)->create();

        Invoice::factory()->for($account)->create(['period' => '2026-11']);

        $response = $this->withHeaders([
            'X-Billing-Client' => 'AutomatedTestRunner',
        ])->postJson('/invoices', [
            'account_id' => $account->id,
            'period' => '2026-11',
            'issued_at' => '2026-11-01',
            'due_date' => '2026-11-20',
            'lines' => [
                [
                    'tariff_id' => $tariff->id,
                    'quantity' => 10,
                    'unit_price' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('period');

        $this->assertDatabaseCount('invoices', 1);
    }

    /**
     * Перевіряє, що звітний контролер рахує агрегати безпосередньо в БД.
     */
    public function test_report_summary_uses_database_aggregates(): void
    {
        Invoice::factory()->count(2)->create(['status' => 'paid', 'total' => 150]);
        Invoice::factory()->create(['status' => 'pending', 'total' => 50]);

        $response = $this->getJson('/reports/invoices');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.count', 3)
            ->assertJsonPath('data.total_amount', 350)
            ->assertJsonPath('data.by_status.0.status', 'paid');
    }
}
