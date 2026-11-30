<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Табл. 4.2, задача 3 (варіант 15): книга в каталозі.
 */
class Book
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly array $authors,
        public readonly int $pubYear
    ) {}
}
