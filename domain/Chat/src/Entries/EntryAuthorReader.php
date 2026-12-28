<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Dto\ActorOrigin;
use App\Engine\Actors\JournalActor;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Reads how the actors show that wrote the entries of a chat.
 */
final readonly class EntryAuthorReader
{
    public function __construct(
        private ActorNameReader $names,
        private UserReader $users,
        private AgentsApi $agents,
        private DriverRegistry $drivers,
        private ActorOriginReader $origins,
    ) {}

    /**
     * The author each actor shows as: an agent by its name and driver's mark, a user by their name, the journal as
     * itself, someone of another journal with its name, and who is gone since by the name it had.
     *
     * @param  list<string>  $actorIds
     * @param  string  $viewerId
     * @return EntryAuthorList
     */
    public function authorsOf(array $actorIds, string $viewerId): EntryAuthorList
    {
        return $this->authorsFor($actorIds, [$viewerId])[$viewerId];
    }

    /**
     * The same authors as seen by each viewer.
     *
     * @param  list<string>  $actorIds
     * @param  non-empty-list<string>  $viewerIds
     * @return array<string, EntryAuthorList>
     */
    public function authorsFor(array $actorIds, array $viewerIds): array
    {
        $authors = [];

        $origins = $this->origins->originsOf($actorIds);

        foreach ($this->names->namesOf($actorIds) as $actorId => $name) {
            $authors[$actorId] = Option::fromArraysValue($origins, $actorId)
                ->map(static fn (ActorOrigin $origin): ChatAuthorData => ChatAuthorData::ofOutsider($name, $origin))
                ->getOrCall(static fn (): ChatAuthorData => self::authorByName($actorId, $name));
        }

        foreach ($this->users->among($actorIds) as $user) {
            $authors[$user->actorId()] = ChatAuthorData::ofUser($user->name());
        }

        foreach ($this->agents->findMany(AgentFilters::forActors($actorIds)) as $agent) {
            $authors[$agent->actorId] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        $lists = [];

        foreach ($viewerIds as $viewerId) {
            $lists[$viewerId] = new EntryAuthorList($authors, $viewerId);
        }

        return $lists;
    }

    /**
     * The author an actor shows as by its name alone: the journal as itself, anyone else by the name it had.
     */
    private static function authorByName(string $actorId, string $name): ChatAuthorData
    {
        if (JournalActor::hasId($actorId)) {
            return ChatAuthorData::journal();
        }

        return ChatAuthorData::ofName($name);
    }
}
