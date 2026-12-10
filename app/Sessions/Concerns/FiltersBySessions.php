<?php

declare(strict_types=1);

namespace App\Sessions\Concerns;

use App\Support\IdList;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives a model that keeps its session in session_id the predicate that keeps the records of several sessions.
 *
 * @deprecated
 */
trait FiltersBySessions
{
    /**
     * The records of the sessions.
     *
     * @param  Builder<static>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function ofSessions(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('session_id', $flatIds);
    }
}
