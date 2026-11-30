<?php

declare(strict_types=1);

namespace App\Tasks;

/**
 * Табл. 4.2, задача 3 (варіант 15): категорія з набором книг (композиція).
 */
class Category
{
    /** @var array<string, Book> */
    private array $books = [];

    public function __construct(
        public readonly string $categoryId,
        public readonly string $name
    ) {}

    public function addBook(Book $book): void
    {
        $this->books[$book->id] = $book;
    }

    public function removeBook(string $id): bool
    {
        if (! isset($this->books[$id])) {
            return false;
        }

        unset($this->books[$id]);

        return true;
    }

    /** @return array<string, Book> */
    public function searchBook(string $title): array
    {
        return array_filter(
            $this->books,
            static fn (Book $book): bool => str_contains(mb_strtolower($book->title), mb_strtolower($title))
        );
    }

    /** @return array<string, Book> */
    public function getBooks(): array
    {
        return $this->books;
    }
}
