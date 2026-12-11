<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InverseRelations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Library extends Model
{
    // ----------[ Relations ]----------

    /**
     * @return HasMany<Book, $this>
     */
    public function lentBooks(): HasMany
    {
        return $this->hasMany(Book::class, 'library_id');
    }

    /**
     * @return HasMany<Reader, $this>
     */
    public function activeReaders(): HasMany
    {
        return $this->hasMany(Reader::class, 'library_id')->where('active', true);
    }
}
