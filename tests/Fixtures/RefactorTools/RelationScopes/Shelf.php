<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationScopes;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A shelf whose relations chain where on its books; one that calls the books' scopes is left.
 */
final class Shelf extends Model
{
    /**
     * @return HasMany<Book, $this>
     */
    public function lentBooksOf(string $readerId): HasMany
    {
        return $this->hasMany(Book::class)
            ->where('reader_id', $readerId)
            ->where('status', BookStatus::Lent);
    }

    /**
     * @return HasMany<Book, $this>
     */
    public function lentBooks(): HasMany
    {
        return $this->hasMany(Book::class)->lent();
    }

    /**
     * @return HasMany<Book, $this>
     */
    public function lentBooksFor(string $readerId): HasMany
    {
        return $this->lentBooks()->where('reader_id', $readerId);
    }
}
