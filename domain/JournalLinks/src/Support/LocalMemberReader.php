<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\JournalLinks\Data\Contract\MemberData;
use Domain\JournalLinks\Enums\RemoteMemberType;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Container\Attributes\Scoped;

/**
 * The users and agents of this journal in a shared chat, as the other journal gets them: an id, a name and what
 * they are, and nothing else.
 */
#[Scoped]
final readonly class LocalMemberReader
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
     * Who takes part here, the users first. Only who is a user or an agent here for certain is sent.
     *
     * @param  JournalLink  $link
     * @return list<MemberData>
     */
    public function of(JournalLink $link): array
    {
        $members = InboxMemberFilters::inInbox($link->inbox_id->get());

        return $this->among($this->inboxes->findMembers($members, new ActorIds()));
    }

    /**
     * The users and agents among the actors, as another journal gets them.
     *
     * @param  list<string>  $actorIds
     * @return list<MemberData>
     */
    public function among(array $actorIds): array
    {
        $members = [];
        $limit = new Some(self::MOST);

        foreach ($this->users->among($actorIds, $limit) as $user) {
            $members[] = self::memberOf($user, RemoteMemberType::User);
        }

        $remaining = self::MOST - count($members);

        if ($remaining === 0) {
            return $members;
        }

        $filters = AgentFilters::forActors($actorIds)->limit($remaining);

        foreach ($this->agents->findMany($filters) as $agent) {
            $members[] = self::memberOf($agent, RemoteMemberType::Agent);
        }

        return $members;
    }

    /**
     * The actor as the other journal gets them.
     */
    private static function memberOf(Actor $actor, RemoteMemberType $type): MemberData
    {
        return MemberData::ofActor($actor, $type);
    }
}
