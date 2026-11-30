<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class InvoiceAccessTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'account_id' => 'UA-771-004',
            'period' => '2026-11',
            'total' => 512.40,
            'status' => 'pending',
            'due_date' => '2026-12-20',
        ];
    }

    /**
     * Негативний сценарій: POST без заголовка X-Billing-Client блокується
     * middleware зі статусом 403 Forbidden.
     */
    public function test_request_without_client_header_is_blocked_by_middleware(): void
    {
        $response = $this->postJson('/invoices', $this->payload());

        $response->assertStatus(403)
            ->assertJson([
                'status' => 'access_denied',
            ]);
    }

    /**
     * Позитивний сценарій: POST із валідним заголовком доходить до контролера
     * (201 Created), а middleware додає службовий заголовок пост-обробки.
     */
    public function test_request_with_valid_header_passes_middleware(): void
    {
        $response = $this->withHeaders([
            'X-Billing-Client' => 'AutomatedTestRunner',
        ])->postJson('/invoices', $this->payload());

        $response->assertStatus(201)
            ->assertHeader('X-Security-Policy', 'Enforced')
            ->assertJsonPath('data.account_id', 'UA-771-004');
    }

    /**
     * Успішний GET-запит конкретного рахунку повертає 200 OK.
     */
    public function test_invoice_can_be_retrieved_by_id(): void
    {
        $response = $this->getJson('/invoices/2');

        $response->assertStatus(200)
            ->assertJsonPath('data.id', 2)
            ->assertJsonPath('data.status', 'pending');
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
