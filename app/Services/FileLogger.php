<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\LoggerInterface;

/**
 * Реалізація логера, що додає записи у файл storage/logs/lab4.log.
 */
final class FileLogger implements LoggerInterface
{
    public function log(string $message): void
    {
        $line = '[FILE] '.$message;
        $directory = dirname(__DIR__, 2).'/storage/logs';

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($directory.'/lab4.log', $line.PHP_EOL, FILE_APPEND | LOCK_EX);

        echo PHP_SAPI === 'cli'
            ? $line.PHP_EOL
            : '<p><strong>'.htmlspecialchars($line, ENT_QUOTES, 'UTF-8').'</strong></p>';
    }
}
