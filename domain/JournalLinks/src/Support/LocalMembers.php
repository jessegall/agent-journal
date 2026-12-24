<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Enums\RemoteMemberKind;
use Domain\JournalLinks\Models\JournalLink;

/**
 * The users and agents of this journal in a shared chat, as the other journal is told of them: an id, a name and what
 * they are, and nothing else.
 */
final readonly class LocalMembers
{
    /**
     * How many the other journal takes.
     */
    private const int MOST = 20;

    public function __construct(
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private UserReader $users,
    ) {}

    /**
     * Who takes part here, the users first. Only who is known to be a user or an agent here is told.
     *
     * @param  JournalLink  $link
     * @return list<MemberData>
     */
    public function of(JournalLink $link): array
    {
        $filters = InboxFilters::all()->withMembers()->only($link->inbox_id->get());

        foreach ($this->inboxes->findMany($filters) as $inbox) {
            return $this->tell($inbox->memberActorIds());
        }

        return [];
    }

    /**
     * The users and agents among the actors, as another journal is told of them.
     *
     * @param  list<string>  $actorIds
     * @return list<MemberData>
     */
    public function tell(array $actorIds): array
    {
        $members = [];

        foreach ($this->users->among($actorIds) as $user) {
            $members[] = self::memberOf($user, RemoteMemberKind::User);
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($actorIds)) as $agent) {
            $members[] = self::memberOf($agent, RemoteMemberKind::Agent);
        }

        return array_slice($members, 0, self::MOST);
    }

    /**
     * The actor as the other journal is told of them.
     */
    private static function memberOf(Actor $actor, RemoteMemberKind $kind): MemberData
    {
        return new MemberData($actor->actorId(), OutsideName::of($actor->name()), $kind->value);
    }
}
