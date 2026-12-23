<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Actors\Dto\ActorOrigin;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Override;

/**
 * Tells the rest of the journal which actors take part from another journal, also once they left or the link ended.
 */
final readonly class RemoteActorOrigins implements ActorOriginSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originsOf(array $actorIds): array
    {
        return RemoteMember::queryUnder(JournalLink::query())
            ->forActorIds($actorIds)
            ->with('root')
            ->get()
            ->mapWithKeys(self::originByActor(...))
            ->all();
    }

    /**
     * Where the member comes from, by the id of its actor.
     *
     * @param  RemoteMember  $member
     * @return array<string, ActorOrigin>
     */
    private static function originByActor(RemoteMember $member): array
    {
        $origin = new ActorOrigin($member->root->journal_name, $member->kind->is(RemoteMemberKind::Agent));

        return [$member->actor_id => $origin];
    }
}
