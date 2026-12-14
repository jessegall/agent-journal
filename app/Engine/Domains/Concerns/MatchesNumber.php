<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of a model with a number: the record of a number, and the newest number first.
 */
trait MatchesNumber
{
    /**
     * Keeps the record of the number.
     *
     * @param  Builder<static>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function withNumber(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * Orders the records by number, the newest first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }
}
