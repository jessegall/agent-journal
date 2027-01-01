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
use Domain\Chat\Support\KnownAgents;

/**
 * Reads how the actors show that wrote the entries of a chat.
 */
final readonly class EntryAuthorReader
{
    public function __construct(
        private ActorNameReader $names,
        private UserReader $users,
        private KnownAgents $agents,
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
        // The journal shows as itself, which takes no read.
        $authors = in_array(JournalActor::ID, $actorIds, true) ? [JournalActor::ID => ChatAuthorData::journal()] : [];
        $unnamed = array_values(array_diff($actorIds, array_keys($authors)));

        foreach ($this->agents->among($unnamed) as $agent) {
            $authors[$agent->actorId] = ChatAuthorData::ofAgent($agent->name, $this->drivers->markOf($agent->driver));
        }

        $otherIds = array_values(array_diff($unnamed, array_keys($authors)));

        if ($otherIds !== []) {
            $authors = [...$authors, ...$this->authorsWhoAreNoAgents($otherIds)];
        }

        $lists = [];

        foreach ($viewerIds as $viewerId) {
            $lists[$viewerId] = new EntryAuthorList($authors, $viewerId);
        }

        return $lists;
    }

    /**
     * The users among the actors, those from elsewhere and those known by their name alone, never the journal.
     *
     * @param  non-empty-list<string>  $actorIds
     * @return array<string, ChatAuthorData>
     */
    private function authorsWhoAreNoAgents(array $actorIds): array
    {
        $authors = [];
        $origins = $this->origins->originsOf($actorIds);
        $names = $this->names->namesOf($actorIds);

        foreach ($names as $actorId => $name) {
            $authors[$actorId] = Option::fromArraysValue($origins, $actorId)
                ->map(static fn (ActorOrigin $origin): ChatAuthorData => ChatAuthorData::ofOutsider($name, $origin))
                ->getOrCall(static fn (): ChatAuthorData => ChatAuthorData::ofName($name));
        }

        foreach ($this->users->among($actorIds) as $user) {
            $actorId = $user->actorId();

            $authors[$actorId] = ChatAuthorData::ofUser($names[$actorId]);
        }

        return $authors;
    }
}
