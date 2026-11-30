<?php

declare(strict_types=1);

namespace App\Models;

use App\Interfaces\ExportableInterface;
use App\Traits\JsonExportTrait;

/**
 * Рахунок за комунальні послуги — конкретна сутність з UML-діаграми.
 */
class Invoice extends AbstractEntity implements ExportableInterface
{
    use JsonExportTrait;

    public function __construct(
        string $id,
        string $createdAt,
        private string $accountId,
        private float $total,
        private string $status = 'pending'
    ) {
        parent::__construct($id, $createdAt);
    }

    public function getDetails(): string
    {
        return parent::baseInfo()
            ." | рахунок: {$this->accountId}"
            ." | сума: {$this->total}"
            ." | статус: {$this->status}";
    }
}
