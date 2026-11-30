<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Singleton-з'єднання з базою даних системи оплати комунальних послуг.
 */
final class Database
{
    private static ?Database $instance = null;

    private function __construct() {}

    private function __clone(): void {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
            echo '<p><strong>Singleton:</strong> Підключення до БД створено</p>';
        }

        return self::$instance;
    }
}
