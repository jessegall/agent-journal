<?php

declare(strict_types=1);

namespace App\Engine\Actors\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives a model whose row belongs to one actor, through its actor_id column, the setters that link the actor and the
 * scopes that find its rows.
 */
trait BelongsToOneActor
{
    /**
     * The actor the row belongs to, if it has been linked.
     *
     * @return Option<string>
     */
    public function ownerActorId(): Option
    {
        return Option::ensure($this->actor_id);
    }

    /**
     * Links the row's actor, without saving.
     */
    protected function setActor(Actor $actor): void
    {
        $this->setAttribute('actor_id', $actor->actorId());
    }

    /**
     * Limits the query to the rows of the actor.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     * @return void
     */
    #[Scope]
    protected function forActor(Builder $query, Actor $actor): void
    {
        $query->where('actor_id', $actor->actorId());
    }

    /**
     * Limits the query to the rows of the actor with the id.
     *
     * @param  Builder<static>  $query
     * @param  string  $actorId
     * @return void
     */
    #[Scope]
    protected function forActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the query to the rows of the actors with the ids.
     *
     * @param  Builder<static>  $query
     * @param  list<string>  $actorIds
     * @return void
     */
    #[Scope]
    protected function forActorIds(Builder $query, array $actorIds): void
    {
        $query->whereIn('actor_id', $actorIds);
    }
}
