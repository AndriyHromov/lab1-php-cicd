<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Табл. 4.4, задача 3 (варіант 15): інкапсуляція алгоритму розрахунку зарплати.
 * Незмінювані дані оголошено як readonly (PHP 8.1+).
 */
class Worker
{
    public function __construct(
        public readonly float $base,
        public readonly int $pcount,
        public readonly float $pp
    ) {}

    /**
     * Формула: Base + (PCount * 0.05 * PP).
     */
    public function calculateSalary(): float
    {
        return round($this->base + ($this->pcount * 0.05 * $this->pp), 2);
    }
}
