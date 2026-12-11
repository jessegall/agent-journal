<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReturnTags;

/**
 * A shelf whose tagged methods say what they return, or forget to.
 */
final class Shelf
{
    /**
     * Whether the book stands on the shelf.
     *
     * @param  class-string  $book
     * @return bool
     */
    public function isShelved(string $book): bool
    {
        return $book !== '';
    }

    /**
     * The titles of the books.
     *
     * @param  list<string>  $books
     * @return string|null
     */
    public function titlesOf(array $books): ?string
    {
        return $books[0] ?? null;
    }

    /**
     * The books by their shelf.
     *
     * @param  array<string, array{title: string,
     *     author: string}>  $books
     * @return string
     */
    public function byShelf(array $books): string
    {
        return array_key_first($books) ?? '';
    }

    /**
     * Puts the book on the shelf.
     *
     * @param  class-string  $book
     */
    public function shelve(string $book): void {}

    /**
     * The shelf's name.
     */
    public function name(): string
    {
        return 'Shelf';
    }

    /**
     * The shelf's books.
     *
     * @param  int  $limit  the most to give
     * @return list<string>
     */
    public function books(int $limit): array
    {
        return array_fill(0, $limit, 'Book');
    }

    /**
     * {@inheritDoc}
     *
     * @param  int  $count
     */
    public function count(int $count): int
    {
        return $count;
    }
}
