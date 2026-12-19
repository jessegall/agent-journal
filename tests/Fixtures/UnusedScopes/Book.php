<?php

declare(strict_types=1);

namespace Tests\Fixtures\UnusedScopes;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Book extends Model
{
    #[Scope]
    protected function lent(Builder $query): void
    {
        $query->where('is_lent', true);
    }

    #[Scope]
    protected function torn(Builder $query): void
    {
        $query->where('is_torn', true);
    }

    /**
     * Nothing calls or names this scope.
     */
    #[Scope]
    protected function lost(Builder $query): void
    {
        $query->where('is_lost', true);
    }
}
