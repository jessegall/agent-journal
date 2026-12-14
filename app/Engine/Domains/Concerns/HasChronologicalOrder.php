<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Domains\ChronologicalPosition;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The scopes of a model whose records are read a few at a time in the order they were created. A parent of such a model
 * gets these reads in its generated relation API.
 */
trait HasChronologicalOrder
{
    /**
     * Keeps the records nearest before the position, or the last ones for none, the last first.
     *
     * @param  Builder<static>  $query
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     */
    #[Scope]
    protected function nearestBefore(Builder $query, Option $position, int $limit): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id')->limit($limit);

        foreach ($position as $before) {
            $query->whereRowValues(['created_at', 'id'], '<', [$before->at, $before->id]);
        }
    }

    /**
     * Keeps the records nearest after the position, or the first ones for none, the first first.
     *
     * @param  Builder<static>  $query
     * @param  Option<ChronologicalPosition>  $position
     * @param  int  $limit
     */
    #[Scope]
    protected function nearestAfter(Builder $query, Option $position, int $limit): void
    {
        $query->orderBy('created_at')->orderBy('id')->limit($limit);

        foreach ($position as $after) {
            $query->whereRowValues(['created_at', 'id'], '>', [$after->at, $after->id]);
        }
    }
}
