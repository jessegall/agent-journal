<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RenameScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A book on a shelf, which takes its shelf scope from the trait.
 */
final class Book extends Model
{
    use BelongsToShelf;

    /**
     * Limits the books to those lent out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lent(Builder $query): void
    {
        $query->where('is_lent', true);
    }
}
