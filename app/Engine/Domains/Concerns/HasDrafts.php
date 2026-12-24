<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\ModelQuery;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lets a record start as a draft of one actor, kept in drafter_id. Until it is published no search, mention, link or agent
 * finds it, and only its drafter opens it.
 */
trait HasDrafts
{
    /**
     * The published records alone.
     *
     * @return ModelQuery<static>
     */
    public static function offeredQuery(): ModelQuery
    {
        return self::query()->published();
    }

    /**
     * The published records and the drafts of the actor who acts now.
     *
     * @return ModelQuery<static>
     */
    public static function reachableQuery(): ModelQuery
    {
        $acting = Container::getInstance()->make(CurrentActor::class)->acting();

        foreach ($acting as $actor) {
            return self::query()->openTo($actor);
        }

        return self::offeredQuery();
    }

    /**
     * {@inheritDoc}
     *
     * @return ModelQuery<static>
     */
    public static function shownQuery(): ModelQuery
    {
        return self::reachableQuery();
    }

    /**
     * Whether the record is still a draft.
     */
    public function isDraft(): bool
    {
        return $this->drafter_id->isDefined();
    }

    /**
     * Keeps the records that are published.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('drafter_id'));
    }

    /**
     * Keeps the drafts of the actor.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function draftedBy(Builder $query, Actor $actor): void
    {
        $query->where($this->qualifyColumn('drafter_id'), $actor->actorId());
    }

    /**
     * Keeps the published records and the drafts of the actor.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     */
    #[Scope]
    protected function openTo(Builder $query, Actor $actor): void
    {
        $query->where(
            static fn (Builder $open): Builder => $open->published()->orWhere('drafter_id', $actor->actorId()),
        );
    }
}
