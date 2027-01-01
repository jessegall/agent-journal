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
        if (! $this->isAnyFromElsewhere()) {
            return [];
        }

        $askedIds = $this->withoutLocal($actorIds);

        if ($askedIds === []) {
            return [];
        }

        return $this->membersAmong($askedIds) + $this->guestsAmong($askedIds);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsFromElsewhere(): array
    {
        $actorIds = [];

        if ($this->links->hasMembers()) {
            $actorIds = RemoteMember::queryUnder(JournalLink::query())->textsOf('actor_id');
        }

        if ($this->links->hasGuests()) {
            array_push($actorIds, ...Guest::query()->textsOf('actor_id'));
        }

        return $actorIds;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isAnyFromElsewhere(): bool
    {
        return $this->links->hasMembers() || $this->links->hasGuests();
    }

    /**
     * The origins of the members of linked journals among the actors.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ActorOrigin>
     */
    private function membersAmong(array $actorIds): array
    {
        if (! $this->links->hasMembers()) {
            return [];
        }

        $members = RemoteMember::queryUnder(JournalLink::query())->forActorIds($actorIds)->with('root')->get();

        return $members->mapWithKeys(self::originByActor(...))->all();
    }

    /**
     * The origins of the guests among the actors.
     *
     * @param  list<string>  $actorIds
     * @return array<string, ActorOrigin>
     */
    private function guestsAmong(array $actorIds): array
    {
        if (! $this->links->hasGuests()) {
            return [];
        }

        return Guest::query()->forActorIds($actorIds)->get()->mapWithKeys(self::originOfGuest(...))->all();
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
