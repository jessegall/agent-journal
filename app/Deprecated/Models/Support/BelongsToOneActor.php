<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope as QueryScope;
use App\Deprecated\Models\Support\HasActorColumns;
use App\Deprecated\Models\Support\ResolvesForActor;
use App\Deprecated\Models\Support\ActorScope;

/**
 * For a model whose rows belong to one actor, kept as actor_type and actor_id: every query sees only the calling
 * actor's rows, the journal's own work on another actor's rows reads them through ownedBy, and a user inspects every
 * actor's rows through acrossOwners.
 *
 * @deprecated
 */
trait BelongsToOneActor
{
    use HasActorColumns;
    use ResolvesForActor;

    public static function bootBelongsToOneActor(): void
    {
        static::addGlobalScope(static::actorScope());
    }

    /**
     * The scope that limits reads to the acting actor's rows; a model whose rows its owner may read overrides it.
     *
     * @return QueryScope<Model>
     */
    protected static function actorScope(): QueryScope
    {
        return new ActorScope(static fn (): CurrentActor => Container::getInstance()->make(CurrentActor::class));
    }

    /**
     * Gives the row to its actor.
     */
    public function belongTo(ActorReference $actor): void
    {
        $this->setAttribute('actor_type', $actor->type);
        $this->setAttribute('actor_id', $actor->id);
    }

    /**
     * The actor the row was made by and belongs to, or the system actor for a row nobody's.
     */
    public function author(): ActorReference
    {
        if ($this->hasNoActorIdentity()) {
            return ActorReference::system();
        }

        return $this->owningActor();
    }

    /**
     * Whether the row was given to this actor.
     */
    public function isOwnedBy(ActorReference $actor): bool
    {
        return $this->getAttribute('actor_id') !== null && $this->owningActor()->isSameAs($actor);
    }

    /**
     * The actor the row belongs to, once it was given to one.
     */
    public function owningActor(): ActorReference
    {
        return ActorReference::fromStored(
            (string) $this->getAttribute('actor_type'),
            (string) $this->getAttribute('actor_id'),
        );
    }

    /**
     * Every actor's rows, for the journal's own work across them: it lifts the current-actor limit and no other scope.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function acrossActors(Builder $query): void
    {
        $query->withoutGlobalScope(static::ownerScope());
    }

    /**
     * The explicit read of one actor's rows, for the journal's own work on that actor; it lifts the current-actor
     * limit.
     *
     * @param  Builder<static>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ownedBy(Builder $query, ActorReference $actor): void
    {
        $query->withoutGlobalScope(static::ownerScope())
            ->where($query->qualifyColumn('actor_type'), $actor->type)
            ->where($query->qualifyColumn('actor_id'), $actor->id);
    }

    /**
     * @return class-string<QueryScope<Model>>
     */
    protected static function ownerScope(): string
    {
        return ActorScope::class;
    }

    private function hasNoActorIdentity(): bool
    {
        return $this->getAttribute('actor_type') === null || $this->getAttribute('actor_id') === null;
    }
}
