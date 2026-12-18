<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameScopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shelf whose books are read through its relation and through builders handed to it.
 */
final class Shelf extends Model
{
    /**
     * The books of the shelf.
     *
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * The books of the relation that stand on the shelf.
     *
     * @return Collection<int, Book>
     */
    public function booksOn(string $shelfId): Collection
    {
        return $this->books()->lent()->forShelf($shelfId)->get();
    }

    /**
     * The books of a builder whose model its doc comment names.
     *
     * @param  Builder<Book>  $books
     * @param  string  $shelfId
     * @return Builder<Book>
     */
    public static function narrowed(Builder $books, string $shelfId): Builder
    {
        return $books->forShelf($shelfId);
    }

    /**
     * The records of a builder whose model the code does not say, left for a hand fix.
     */
    public static function untied(Builder $records, string $shelfId): Builder
    {
        return $records->ofShelf($shelfId);
    }
}
