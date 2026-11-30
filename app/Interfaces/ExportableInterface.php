<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Контракт експорту сутності у формат JSON.
 */
interface ExportableInterface
{
    public function exportToJson(): string;
}
