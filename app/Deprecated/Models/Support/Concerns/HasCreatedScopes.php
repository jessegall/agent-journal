<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of a journal model by the moment its records were made; the resolver scopes leave them out for a model
 * without a created column.
 *
 * @deprecated
 */
trait HasCreatedScopes
{
    /**
     * The records made before the moment.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function createdBefore(Builder $query, CarbonImmutable $moment): void
    {
        $column = $this->getQualifiedCreatedAtColumn();

        $query->where($column, '<', $moment);
    }

    /**
     * The records made after the moment.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function createdAfter(Builder $query, CarbonImmutable $moment): void
    {
        $column = $this->getQualifiedCreatedAtColumn();

        $query->where($column, '>', $moment);
    }

    /**
     * The records in the order they were made, oldest first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy($this->getQualifiedCreatedAtColumn());
    }

    /**
     * The records in the order they were made, newest first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc($this->getQualifiedCreatedAtColumn());
    }
}
