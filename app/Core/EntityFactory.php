<?php

declare(strict_types=1);

namespace App\Core;

use App\Legacy\AbstractEntity;
use App\Legacy\Consumer;
use App\Legacy\Invoice;
use InvalidArgumentException;

/**
 * Централізоване створення сутностей за рядковим іменем типу.
 */
final class EntityFactory
{
    public function createEntity(string $type, array $data): AbstractEntity
    {
        return match ($type) {
            'invoice' => new Invoice(
                (string) ($data['id'] ?? ''),
                (string) ($data['createdAt'] ?? ''),
                (string) ($data['accountId'] ?? ''),
                (float) ($data['total'] ?? 0.0),
                (string) ($data['status'] ?? 'pending'),
            ),
            'consumer' => new Consumer(
                (string) ($data['id'] ?? ''),
                (string) ($data['createdAt'] ?? ''),
                (string) ($data['name'] ?? ''),
                (string) ($data['accountNumber'] ?? ''),
            ),
            default => throw new InvalidArgumentException("Невідомий тип сутності: {$type}"),
        };
    }
}
