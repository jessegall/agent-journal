<?php

declare(strict_types=1);

namespace App\Support\Eloquent;

use App\Actors\Contracts\CurrentActor;
use App\Support\ActorReference;
use Closure;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope as QueryScope;

/**
 * For a model whose rows belong to one actor, kept as actor_type and actor_id: every query sees only the calling
 * actor's rows, the journal's own work on another actor's rows reads them through ownedBy, and a user inspects every
 * actor's rows through acrossOwners.
 */
trait BelongsToOneActor
{
    use HasActorColumns;
    use ReadsForActor;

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
        if ($this->getAttribute('actor_type') === null || $this->getAttribute('actor_id') === null) {
            return ActorReference::system();
        }

        return $this->owningActor();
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
    #[Scope]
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
    #[Scope]
    protected function ownedBy(Builder $query, ActorReference $actor): void
    {
        $query->withoutGlobalScope(static::ownerScope())->where(
            $query->qualifyColumn('actor_type'),
            $actor->type,
        )->where($query->qualifyColumn('actor_id'), $actor->id);
    }

    /**
     * @return class-string<QueryScope<Model>>
     */
    protected static function ownerScope(): string
    {
        return ActorScope::class;
    }

    /**
     * The row locked for a change that must happen once, among the actor's own rows or the rows no actor holds yet,
     * such as a run nobody follows; the missing closure fails the read when the actor may not have it.
     *
     * @param  Closure(): never  $missing
     */
    public static function lockedForActorOrUnheld(string $id, Closure $missing): static
    {
        return static::query()->forActor()->whereKey($id)->lockForUpdate()->firstOr(
            fn () => static::query()
                ->withoutGlobalScope(static::ownerScope())
                ->whereNull('actor_id')
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOr($missing),
        );
    }
}
