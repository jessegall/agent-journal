<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\MessageFilters;
use Domain\JournalLinks\Data\GuestVisitData;
use Domain\JournalLinks\Models\Guest;

/**
 * Lets the one who holds a link into its chat to read along.
 */
final readonly class GuestAdmitter
{
    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private LinkedJournalsCache $outsiders,
        private GuestHosts $hosts,
    ) {}

    /**
     * Makes the guest a session comes in as; none when the inviter may not let someone into the chat any more.
     *
     * @param  string  $inboxId
     * @param  string  $inviterActorId
     * @param  bool  $readsEarlier
     * @param  string  $sessionDigest
     * @return Option<GuestVisitData>
     */
    public function visitFor(
        string $inboxId,
        string $inviterActorId,
        bool $readsEarlier,
        string $sessionDigest,
    ): Option {
        if (! $this->hosts->mayInvite($inviterActorId, $inboxId)) {
            return new None();
        }

        $filters = InboxFilters::forAnyOf([$inviterActorId])->only($inboxId)->withMembers();

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            $guest = Guest::create($inbox->id, __('journal-links.guest.name'));

            $guest->getConnection()->afterCommit($this->outsiders->forget(...));

            $newest = $this->lastNumberIn($inbox->id);

            return new Some(GuestVisitData::from([
                'sessionDigest' => $sessionDigest,
                'guestActorId' => $guest->actor_id,
                'afterNumber' => $readsEarlier ? 0 : $newest,
                'joinedNumber' => $newest,
                'agentName' => $this->agentNameIn($inbox),
            ]));
        }

        return new None();
    }

    /**
     * Puts the guest among the members of the chat, to read it.
     */
    public function enter(string $inboxId, GuestVisitData $visit): void
    {
        $this->inboxes->addMember($inboxId, $visit->guestActorId, InboxAccess::Read);
    }

    /**
     * The number of the newest message of the chat; zero for a chat without one.
     */
    private function lastNumberIn(string $inboxId): int
    {
        $newest = $this->inboxes->findMessages(MessageFilters::inInbox($inboxId)->last(1))->first();

        return Option::fromValue($newest)->map(static fn (MessageContract $last): int => $last->number)->getOrElse(0);
    }

    /**
     * The name of the agent of the chat; none for a chat without one.
     *
     * @param  InboxContract  $inbox
     * @return Option<string>
     */
    private function agentNameIn(InboxContract $inbox): Option
    {
        $agents = $this->agents->findMany(AgentFilters::forActors($inbox->memberActorIds())->limit(1));

        return Option::fromValue($agents->first())->map(static fn (AgentContract $agent): string => $agent->name);
    }
}
