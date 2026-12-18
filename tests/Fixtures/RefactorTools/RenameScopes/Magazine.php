<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A magazine with a shelf scope of its own, which the rename leaves alone.
 */
final class Magazine extends Model
{
    /**
     * Limits the magazines to those on the shelf.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofShelf(Builder $query, string $shelfId): void
    {
        $query->where('rack_id', $shelfId);
    }
}
