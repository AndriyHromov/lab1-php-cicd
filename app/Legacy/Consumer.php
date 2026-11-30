<?php

declare(strict_types=1);

namespace App\Legacy;

/**
 * Споживач комунальних послуг — друга конкретна сутність ієрархії.
 */
class Consumer extends AbstractEntity
{
    public function __construct(
        string $id,
        string $createdAt,
        private string $name,
        private string $accountNumber
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getDetails(): string
    {
        return parent::baseInfo()
            ." | ПІБ: {$this->name}"
            ." | особовий рахунок: {$this->accountNumber}";
    }
}
