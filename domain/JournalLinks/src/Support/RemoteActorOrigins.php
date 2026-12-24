<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Records\RecordReference;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Override;

/**
 * Tells the rest of the journal which actors take part from another journal, also once they left or the link ended.
 */
final readonly class RemoteActorOrigins implements ActorOriginSource
{
    public function __construct(private LinkedJournalsCache $links) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originsOf(array $actorIds): array
    {
        if (! $this->links->isAnyLinked()) {
            return [];
        }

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
        $place = $member->root
            ->inbox_id
            ->map(static fn (string $id): RecordReference => RecordReference::to(Inbox::class, $id));
        $isAgent = $member->kind->is(RemoteMemberKind::Agent);

        $origin = new ActorOrigin($member->root->journal_name, $isAgent, $place);

        return [$member->actor_id => $origin];
    }
}
