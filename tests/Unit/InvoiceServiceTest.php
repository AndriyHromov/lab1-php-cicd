<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\InvoiceService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Модульні тести чистої бізнес-логіки без бази даних і HTTP-ядра.
 */
class InvoiceServiceTest extends TestCase
{
    private InvoiceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new InvoiceService;
    }

    public function test_calculates_invoice_total_from_lines(): void
    {
        $total = $this->service->calculateTotal([
            ['quantity' => 120, 'unit_price' => 4.32],
            ['quantity' => 10, 'unit_price' => 5.00],
        ]);

        $this->assertSame(568.40, $total);
    }

    public function test_calculates_discounted_total_correctly(): void
    {
        $this->assertSame(850.0, $this->service->calculateDiscountedTotal(1000.0, 15.0));
        $this->assertSame(1000.0, $this->service->calculateDiscountedTotal(1000.0, 0.0));
    }

    public function test_throws_exception_for_invalid_discount_percentage(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedTotal(500.0, 120.0);
    }
}
