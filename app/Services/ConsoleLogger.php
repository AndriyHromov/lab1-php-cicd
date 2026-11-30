<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;

/**
 * Реалізація логера, що виводить повідомлення на консоль/у браузер.
 */
final class ConsoleLogger implements LoggerInterface
{
    public function log(string $message): void
    {
        $line = '[CONSOLE] '.$message;

        echo PHP_SAPI === 'cli'
            ? $line.PHP_EOL
            : '<p><strong>'.htmlspecialchars($line, ENT_QUOTES, 'UTF-8').'</strong></p>';
    }
}
