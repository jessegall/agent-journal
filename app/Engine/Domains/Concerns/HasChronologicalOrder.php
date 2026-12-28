<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\ChronologicalPosition;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of a model whose records are read a few at a time in the order they were created. A parent of such a model
 * gets these reads in its generated relation API.
 */
trait HasChronologicalOrder
{
    /**
     * Keeps the last records, at most the limit, the last first.
     *
     * @param  Builder<static>  $query
     * @param  int  $limit
     */
    #[Scope]
    protected function lastUpTo(Builder $query, int $limit): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit);
    }

    /**
     * Keeps the records nearest before the position, at most the limit, the last first.
     *
     * @param  Builder<static>  $query
     * @param  ChronologicalPosition  $before
     * @param  int  $limit
     */
    #[Scope]
    protected function nearestBefore(Builder $query, ChronologicalPosition $before, int $limit): void
    {
        $query->writtenBefore($before)->lastUpTo($limit);
    }

    /**
     * Keeps the records before the position.
     *
     * @param  Builder<static>  $query
     * @param  ChronologicalPosition  $before
     */
    #[Scope]
    protected function writtenBefore(Builder $query, ChronologicalPosition $before): void
    {
        $query->whereRowValues(['created_at', 'id'], '<', [$before->at, $before->id]);
    }

    /**
     * Keeps the records after the position.
     *
     * @param  Builder<static>  $query
     * @param  ChronologicalPosition  $after
     */
    #[Scope]
    protected function writtenAfter(Builder $query, ChronologicalPosition $after): void
    {
        $query->whereRowValues(['created_at', 'id'], '>', [$after->at, $after->id]);
    }

    /**
     * Keeps the record at the position and those after it.
     *
     * @param  Builder<static>  $query
     * @param  ChronologicalPosition  $start
     */
    #[Scope]
    protected function writtenFromPosition(Builder $query, ChronologicalPosition $start): void
    {
        $query->whereRowValues(['created_at', 'id'], '>=', [$start->at, $start->id]);
    }

    /**
     * Keeps the first records, at most the limit, the first first.
     *
     * @param  Builder<static>  $query
     * @param  int  $limit
     */
    #[Scope]
    protected function firstUpTo(Builder $query, int $limit): void
    {
        $query->orderBy('created_at')->orderBy('id')->limit($limit);
    }

    /**
     * Keeps the records nearest after the position, at most the limit, the first first.
     *
     * @param  Builder<static>  $query
     * @param  ChronologicalPosition  $after
     * @param  int  $limit
     */
    #[Scope]
    protected function nearestAfter(Builder $query, ChronologicalPosition $after, int $limit): void
    {
        $query->writtenAfter($after)->firstUpTo($limit);
    }
}
