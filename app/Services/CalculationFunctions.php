<?php

declare(strict_types=1);

namespace App\Services;

use Exception;

/**
 * Функції лабораторної роботи 3, збережені для сумісності головного скрипта.
 */
function calculateInvoiceTotal(float $unitPrice, int $quantity): float
{
    return round($unitPrice * $quantity, 2);
}

function applyDiscount(float $price, float $discount): float
{
    if ($discount < 0 || $discount > 100) {
        throw new Exception('Неприпустиме значення знижки!');
    }

    return round($price - ($price * ($discount / 100)), 2);
}
