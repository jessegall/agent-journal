<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ScopeStubs;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A book with one query scope.
 */
final class Book extends Model
{
    /**
     * The books on the shelf, of the copies given.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onShelf(Builder $query, string $shelf, int ...$copies): void
    {
        $query->where('shelf', $shelf)->whereIn('copy', $copies);
    }
}
