<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Базова абстракція для сутностей системи оплати комунальних послуг.
 * Використано Constructor Property Promotion (PHP 8.0+).
 */
abstract class AbstractEntity
{
    public function __construct(
        protected string $id,
        protected string $createdAt
    ) {}

    abstract public function getDetails(): string;

    /**
     * Спільна частина опису будь-якої сутності.
     * Використовується нащадками через parent::.
     */
    protected function baseInfo(): string
    {
        return "ID: {$this->id}, створено: {$this->createdAt}";
    }
}
