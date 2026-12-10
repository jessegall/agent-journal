<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Concerns;

use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Orders a model's rows by their sortable ULID, which follows the order the rows were written in.
 *
 * @deprecated
 */
trait OrdersById
{
    /**
     * The rows in the order they were written, oldest first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy($this->getQualifiedKeyName());
    }

    /**
     * The rows newest first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc($this->getQualifiedKeyName());
    }
}
