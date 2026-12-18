<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RelationScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A book on a shelf, with one scope already.
 */
final class Book extends Model
{
    /**
     * Limits the books to those lent out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lent(Builder $query): void
    {
        $query->where('status', BookStatus::Lent);
    }
}
