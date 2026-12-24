<?php

declare(strict_types=1);

namespace App\Engine\Actors\Concerns;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\ModelQuery;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gives a private model whose row belongs to one actor, through its actor_id column, the rows a viewer may see: those of
 * the user the viewer works for and of every agent of that user. An owner of the journal sees them all.
 */
trait SharedWithItsUser
{
    /**
     * Keeps the records the viewer may see.
     *
     * @param  ModelQuery<static>  $query
     * @param  Actor  $viewer
     * @return void
     */
    public static function limitToViewer(ModelQuery $query, Actor $viewer): void
    {
        $query->visibleTo($viewer);
    }

    /**
     * Limits the query to the rows the actor may see.
     *
     * @param  Builder<static>  $query
     * @param  Actor  $actor
     * @return void
     */
    #[Scope]
    protected function visibleTo(Builder $query, Actor $actor): void
    {
        $container = Container::getInstance();

        if (! $container->make(JournalOwners::class)->includes($actor)) {
            $query->whereIn('actor_id', $container->make(ActorUserReader::class)->idsBeside($actor));
        }
    }
}
