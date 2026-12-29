<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\FoundByAny;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\Models\RecordShare;
use App\Engine\Records\RecordOwnerFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query;

/**
 * Keeps the artifacts a viewer may read: an agent its own, those of the agents below it and those shared with it or its
 * project; a user those of the user, of the agents that work for the user and those shared with the user. Owning the
 * journal opens nothing.
 */
final readonly class ArtifactViewerFilter
{
    public function __construct(private RecordOwnerFilter $owners, private UserReader $users) {}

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

        // The ids of the users are kept, so a search over every sort of record asks for none of them.
        if (! in_array($viewerId, $this->users->ids(), true)) {
            $this->owners->limit($query, OwnerChoice::ofGroup(OwnerGroup::Mine), $viewerId);

            return;
        }

        $audiences = [Audience::ofActor($viewerId)];
        $shared = RecordShare::query()->recordIdsWithAny($query->getModel()->getMorphClass(), $audiences);

        $finds = [
            self::keysHeldBy($query, 'user_id', $viewerId),
            self::keysHeldBy($query, 'actor_id', $viewerId),
            $shared->toBase(),
        ];

        // Each find has an index of its own, which one condition with three choices has not.
        $query->where(static fn (Builder $found) => FoundByAny::keep($found, $finds));
    }

    /**
     * A find of the keys of the records that hold the actor in the column.
     *
     * @param  Builder<*>  $query
     * @param  string  $column
     * @param  string  $actorId
     * @return Query\Builder
     */
    private static function keysHeldBy(Builder $query, string $column, string $actorId): Query\Builder
    {
        $model = $query->getModel();

        return $model->newQuery()->select($model->getQualifiedKeyName())->where($column, $actorId)->toBase();
    }
}
