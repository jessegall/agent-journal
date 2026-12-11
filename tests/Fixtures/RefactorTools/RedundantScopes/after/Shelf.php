<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RedundantScopes;

/**
 * Reads of books through scopes that only repeat builder methods.
 */
final class Shelf
{
    public function book(string $id): Book
    {
        return Book::query()->findOrFail($id);
    }

    public function maybeBook(string $id): ?Book
    {
        return Book::query()->find($id);
    }

    public function books(array $ids): array
    {
        return Book::query()->whereKey($ids)->latest()->get()->all();
    }

    public function byAuthor(string $author): array
    {
        return Book::query()->byAuthor($author)->newestFirstWithTies()->get()->all();
    }
}
