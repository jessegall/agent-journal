<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scope of a journal model by the moment its records last changed; the resolver scopes leave it out for a model
 * without an updated column.
 *
 * @deprecated
 */
trait HasUpdatedScopes
{
    /**
     * The records changed since the moment.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function updatedSince(Builder $query, CarbonImmutable $moment): void
    {
        $column = $this->getQualifiedUpdatedAtColumn();

        $query->where($column, '>=', $moment);
    }
}
