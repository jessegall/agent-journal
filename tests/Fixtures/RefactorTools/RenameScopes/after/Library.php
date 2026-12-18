<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameScopes;

use Illuminate\Database\Eloquent\Collection;

/**
 * Reads books and magazines by their shelf.
 */
final class Library
{
    /**
     * The books on the shelf, through a query of the model.
     *
     * @return Collection<int, Book>
     */
    public function books(string $shelfId): Collection
    {
        return Book::query()->forShelf($shelfId)->get();
    }

    /**
     * The books on the shelf, through the scope called on the model's class.
     *
     * @return Collection<int, Book>
     */
    public function shelvedBooks(string $shelfId): Collection
    {
        return Book::forShelf($shelfId)->get();
    }

    /**
     * The magazines on the shelf, whose scope of the same name stays.
     *
     * @return Collection<int, Magazine>
     */
    public function magazines(string $shelfId): Collection
    {
        return Magazine::query()->ofShelf($shelfId)->get();
    }

    /**
     * The books on the shelf, through the scope named in a list.
     *
     * @return Collection<int, Book>
     */
    public function listedBooks(string $shelfId): Collection
    {
        return Book::query()->scopes(['forShelf' => [$shelfId]])->get();
    }

    /**
     * The magazines on the shelf, whose scope named in a list stays.
     *
     * @return Collection<int, Magazine>
     */
    public function listedMagazines(string $shelfId): Collection
    {
        return Magazine::query()->scopes(['ofShelf' => [$shelfId]])->get();
    }
}
