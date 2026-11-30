<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Дизельний двигун — перший рівень ієрархії.
 */
class DieselEngine extends Engine
{
    public function startEngine(): string
    {
        return parent::baseMessage().'дизельний двигун запущено, подачу пального відкрито';
    }
}
