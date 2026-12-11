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
        return Book::query()->withId($id)->firstOrFail();
    }

    public function maybeBook(string $id): ?Book
    {
        return Book::query()->withId($id)->first();
    }

    public function books(array $ids): array
    {
        return Book::query()->withIds($ids)->newestFirst()->get()->all();
    }

    public function byAuthor(string $author): array
    {
        return Book::query()->byAuthor($author)->newestFirstWithTies()->get()->all();
    }
}
