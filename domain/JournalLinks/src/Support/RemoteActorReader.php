<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\ActorOriginSource;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Core\Agents\Contracts\AgentActorType;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Models\Guest;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Models\RemoteMember;
use Illuminate\Support\Arr;
use Override;

/**
 * Shows the rest of the journal which actors take part from outside it, also once they left or the link ended.
 */
final readonly class RemoteActorReader implements ActorOriginSource
{
    public function __construct(
        private LinkedJournalsCache $links,
        private UserReader $users,
        private AgentActorType $agents,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function originsOf(array $actorIds): array
    {
        if (! $this->links->isAnyLinked()) {
            return [];
        }

        $askedIds = $this->withoutLocal($actorIds);

        if ($askedIds === []) {
            return [];
        }

        $members = RemoteMember::queryUnder(JournalLink::query())->forActorIds($askedIds)->with('root')->get();
        $guests = Guest::query()->forActorIds($askedIds)->get();

        return $members->mapWithKeys(self::originByActor(...))
            ->union($guests->mapWithKeys(self::originOfGuest(...)))
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsFromElsewhere(): array
    {
        if (! $this->links->isAnyLinked()) {
            return [];
        }

        return [
            ...RemoteMember::queryUnder(JournalLink::query())->textsOf('actor_id'),
            ...Guest::query()->textsOf('actor_id'),
        ];
    }

    /**
     * The ids without those of the users and agents of this journal, who never come from elsewhere.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function withoutLocal(array $actorIds): array
    {
        $others = array_diff($actorIds, $this->users->ids());

        return array_values(Arr::reject($others, $this->agents->includesId(...)));
    }

    /**
     * Where the guest comes from, by the id of its actor: the one chat it joined.
     *
     * @param  Guest  $guest
     * @return array<string, ActorOrigin>
     */
    private static function originOfGuest(Guest $guest): array
    {
        $place = new Some(RecordReference::to(Inbox::class, $guest->inbox_id));

        return [$guest->actor_id => new ActorOrigin(__('journal-links.guest.name'), false, $place)];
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
            ->map(RecordReference::to(Inbox::class, ?));

        $isAgent = $member->type->is(RemoteMemberType::Agent);

        $origin = new ActorOrigin($member->root->journal_name, $isAgent, $place);

        return [$member->actor_id => $origin];
    }
}
