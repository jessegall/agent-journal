<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorUserSource;
use App\Engine\Domains\Contracts\Journal;
use App\Models\User;

/**
 * Reads which user stands behind an actor: an agent works for one, and a user stands for themselves. What belongs to an
 * actor belongs to that user too, and to the agents that work for the same user.
 */
final readonly class ActorUserReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The actor id of the user the actor works for, or its own when it works for nobody.
     */
    public function userIdOf(string $actorId): string
    {
        foreach ($this->sources() as $source) {
            foreach ($source->userIdOf($actorId) as $userId) {
                return $userId;
            }
        }

        return $actorId;
    }

    /**
     * Whether the actor may manage what belongs to the other one: it works for the same user, or owns the journal.
     */
    public function manages(Actor $actor, string $holderId): bool
    {
        $actorId = $actor->actorId();

        return User::ownsJournal($actorId) || $this->userIdOf($actorId) === $this->userIdOf($holderId);
    }

    /**
     * The user behind the actor, with every actor that works for that user.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function idsBeside(Actor $actor): array
    {
        return $this->idsUnder($this->userIdOf($actor->actorId()));
    }

    /**
     * The actor itself, with every actor that works for it: the agents of a user, and nobody for an agent.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsUnder(string $actorId): array
    {
        $ids = [$actorId];

        foreach ($this->sources() as $source) {
            $ids = [...$ids, ...$source->actorIdsOf($actorId)];
        }

        return $ids;
    }

    /**
     * What tells which user an actor works for.
     *
     * @return iterable<ActorUserSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(ActorUserSource::class)->make();
    }
}
