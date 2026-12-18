<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * A record that stands on one shelf.
 */
trait BelongsToShelf
{
    /**
     * Limits the records to those on the shelf.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forShelf(Builder $query, string $shelfId): void
    {
        $query->where('shelf_id', $shelfId);
    }
}
