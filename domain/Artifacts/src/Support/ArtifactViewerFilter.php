<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\RecordOwnerFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps the artifacts a viewer may read: an agent its own, those of the agents below it and those shared with it or its
 * project; a user those of the user and of the agents that work for the user. Owning the journal opens nothing.
 */
final readonly class ArtifactViewerFilter
{
    public function __construct(private RecordOwnerFilter $owners, private UserActorType $users) {}

    /**
     * Limits the query to the artifacts the viewer may read.
     *
     * @param  Builder<*>  $query
     * @param  Actor  $viewer
     * @return void
     */
    public function limit(Builder $query, Actor $viewer): void
    {
        $viewerId = $viewer->actorId();

        if (! $this->users->includes($viewer)) {
            $this->owners->limit($query, OwnerChoice::ofGroup(OwnerGroup::Mine), $viewerId);

            return;
        }

        $query->where(static fn (Builder $own): Builder => $own
            ->where($query->qualifyColumn('user_id'), $viewerId)
            ->orWhere($query->qualifyColumn('actor_id'), $viewerId));
    }
}
