<?php

declare(strict_types=1);

namespace App\Engine\Actors\Concerns;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives a model whose row belongs to one actor, through its actor_id column, the scope that finds that actor's rows.
 */
trait BelongsToOneActor
{
    /**
     * Limits the query to the rows of the actor.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     * @return void
     */
    #[Scope]
    protected function ofActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->getKey());
    }

    /**
     * Limits the query to the rows of the actor with the id.
     *
     * @param  Builder<static>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function ofActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }
}
