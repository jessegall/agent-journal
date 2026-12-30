<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Core\Inboxes\Models\InboxMember;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the actor ids of each inbox's members in the order they joined.
 *
 * @implements ResultFormat<Collection<string, list<string>>>
 */
final readonly class InboxMemberActors implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        $filters->assertLoadsNothing();

        /**
         * @var Collection<string, InboxMember> $members
         */
        $members = $filters->everyRecordOf($query->select(['id', 'inbox_id', 'actor_id']));

        return $members->groupBy(static fn (InboxMember $member): string => $member->inbox_id)
            ->map(self::actorIdsOf(...));
    }

    /**
     * The actor ids of the members.
     *
     * @param  Collection<array-key, InboxMember>  $group
     * @return list<string>
     */
    private static function actorIdsOf(Collection $group): array
    {
        return $group->map(static fn (InboxMember $member): string => $member->actor_id)->values()->all();
    }
}
