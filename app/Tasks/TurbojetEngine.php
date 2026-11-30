<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Турбореактивний двигун — другий рівень ієрархії.
 */
class TurbojetEngine extends Engine
{
    public function startEngine(): string
    {
        return parent::baseMessage().'турбореактивний двигун вийшов на робочі оберти';
    }
}
