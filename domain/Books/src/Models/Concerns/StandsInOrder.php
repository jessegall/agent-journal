<?php

declare(strict_types=1);

namespace Domain\Books\Models\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives a record its position among the others beside it, counted from 1. A command that met another change of the order
 * is done again, so two records never get the same one.
 */
trait StandsInOrder
{
    /**
     * Sets the position right after the other one, or the first when there is none, and moves those behind it up.
     *
     * @param  Builder<covariant static>  $others
     * @param  Option<static>  $previous
     */
    private function insertAmong(Builder $others, Option $previous = new None()): void
    {
        $this->position = $previous->map(static fn (self $other): int => $other->position)->getOrElse(0) + 1;

        $this->makeRoomAmong($others);
    }

    /**
     * Moves every other record at or after this position further down.
     *
     * @param  Builder<covariant static>  $others
     */
    private function makeRoomAmong(Builder $others): void
    {
        $behind = $others->toBase()->where('position', '>=', $this->position);

        if ($this->exists) {
            $behind->where('id', '<>', $this->id);
        }

        $behind->increment('position');
    }

    /**
     * Puts the records in their order.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->orderBy($this->qualifyColumn('position'))->orderBy($this->qualifyColumn('id'));
    }

    /**
     * Puts the last record first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function lastFirst(Builder $query): void
    {
        $query->orderByDesc('position')->orderByDesc('id');
    }
}
