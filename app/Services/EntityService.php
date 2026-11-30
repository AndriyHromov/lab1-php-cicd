<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;

require_once __DIR__.'/CalculationFunctions.php';

/**
 * Бізнес-логіка з інверсією залежностей: логер передається через конструктор.
 */
class EntityService
{
    public function __construct(
        private LoggerInterface $logger
    ) {}

    public function registerPayment(string $accountId, float $amount): void
    {
        $this->logger->log("Зареєстровано оплату для рахунка {$accountId} на суму {$amount}");
    }

    public function calculateDiscountedTotal(float $total, float $discount): float
    {
        $result = applyDiscount($total, $discount);
        $this->logger->log("Розраховано суму зі знижкою {$discount} %: {$result}");

        return $result;
    }
}
