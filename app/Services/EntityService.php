<?php

declare(strict_types=1);

/**
 * Спрощена реалізація операції Invoice::calculateTotal().
 * Отримує ціну за одиницю та кількість, повертає суму рахунку.
 */
function calculateInvoiceTotal(float $unitPrice, int $quantity): float
{
    return round($unitPrice * $quantity, 2);
}

/**
 * Застосовує знижку до суми рахунку.
 * Неприпустиме значення знижки (<0 або >100) генерує виняток.
 */
function applyDiscount(float $price, float $discount): float
{
    if ($discount < 0 || $discount > 100) {
        throw new Exception('Неприпустиме значення знижки!');
    }

    return round($price - ($price * ($discount / 100)), 2);
}
