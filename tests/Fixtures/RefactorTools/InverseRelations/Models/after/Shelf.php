<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InverseRelations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Shelf extends Model
{
    public function label(): string
    {
        return 'shelf';
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'shelf_id');
    }
}
