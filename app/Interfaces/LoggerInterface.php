<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Абстракція журналювання для застосування Dependency Injection.
 */
interface LoggerInterface
{
    public function log(string $message): void;
}
