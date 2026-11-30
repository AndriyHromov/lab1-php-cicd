<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Табл. 4.3, задача 4 (варіант 15): базовий абстрактний двигун.
 */
abstract class Engine
{
    public function __construct(
        protected readonly string $model
    ) {}

    abstract public function startEngine(): string;

    protected function baseMessage(): string
    {
        return "Двигун {$this->model}: ";
    }
}
