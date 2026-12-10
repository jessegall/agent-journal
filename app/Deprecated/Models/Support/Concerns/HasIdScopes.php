<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Concerns;

use App\Deprecated\Support\IdList;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scope every journal model has for reading its records by id; a record a command names is read with #[Bind].
 *
 * @deprecated
 */
trait HasIdScopes
{
    /**
     * The records with one of the ids.
     *
     * @param  Builder<static>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function withId(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereKey($flatIds);
    }
}
