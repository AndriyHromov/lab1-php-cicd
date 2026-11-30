<?php

declare(strict_types=1);

/**
 * Табл. 3.2, задача 6 (варіант 15): сума натуральних чисел від 1 до N.
 * Дані з клавіатури у прикладі задані змінною $sumInput у index.php.
 */
function sumNaturalNumbers(int $limit): int
{
    if ($limit < 1) {
        throw new InvalidArgumentException('Межа має бути натуральним числом.');
    }

    return array_sum(range(1, $limit));
}

/**
 * Табл. 3.3, задача 3 (варіант 15): вибрати останні три слова рядка.
 */
function lastThreeWords(string $text): string
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return implode(' ', array_slice($words, -3));
}

/**
 * Табл. 3.4, задача 3 (варіант 15): перемішати всі слова рядка випадково.
 */
function shuffleWords(string $text): string
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    shuffle($words);

    return implode(' ', $words);
}
