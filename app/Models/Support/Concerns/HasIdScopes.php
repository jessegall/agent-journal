<?php

declare(strict_types=1);

namespace App\Models\Support\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scope every journal model has for reading its records by id; a record a command names is read with #[Bind].
 */
trait HasIdScopes
{
    /**
     * The records with one of the ids.
     *
     * @param  Builder<static>  $query
     * @param  list<string>|string  $ids
     */
    #[Scope]
    protected function withId(Builder $query, array|string $ids): void
    {
        $query->whereKey($ids);
    }
}
