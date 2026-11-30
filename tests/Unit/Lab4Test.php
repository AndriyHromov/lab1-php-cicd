<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use App\Core\EntityFactory;
use App\Tasks\Worker;
use PHPUnit\Framework\TestCase;

final class Lab4Test extends TestCase
{
    public function test_singleton_returns_the_same_instance(): void
    {
        $this->assertSame(Database::getInstance(), Database::getInstance());
    }

    public function test_factory_creates_invoice(): void
    {
        $invoice = (new EntityFactory)->createEntity('invoice', [
            'id' => 'INV-1',
            'createdAt' => '2026-11-30',
            'accountId' => '771',
            'total' => 486.35,
        ]);

        $this->assertStringContainsString('INV-1', $invoice->getDetails());
    }

    public function test_worker_salary_formula(): void
    {
        $worker = new Worker(5000.0, 120, 250.0);

        $this->assertSame(6500.0, $worker->calculateSalary());
    }
}
