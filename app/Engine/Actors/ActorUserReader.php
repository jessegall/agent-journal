<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorUserSource;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Dto\ActorWithUser;
use App\Engine\Domains\Contracts\Journal;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which user stands behind an actor: an agent works for one, and a user stands for themselves. What belongs to an
 * actor belongs to that user too, and to the agents that work for the same user.
 */
#[Scoped]
final readonly class ActorUserReader
{
    public function __construct(private Journal $journal, private UserReader $users) {}

    /**
     * The actor id of the user the actor works for, or its own when it works for nobody.
     */
    public function userIdOf(string $actorId): string
    {
        // A user stands for themselves, and the ids of the users are kept.
        if (in_array($actorId, $this->users->ids(), true)) {
            return $actorId;
        }

        foreach ($this->sources() as $source) {
            foreach ($source->userIdOf($actorId) as $userId) {
                return $userId;
            }
        }

        return $actorId;
    }

    /**
     * The actor id of the user behind each of the actors, by its id, read at once; its own for one that works for nobody.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function userIdsOf(array $actorIds): array
    {
        $userIds = array_combine($actorIds, $actorIds);
        $asked = array_values(array_diff($actorIds, $this->users->ids()));

        if ($asked === []) {
            return $userIds;
        }

        foreach ($this->sources() as $source) {
            $userIds = array_replace($userIds, $source->userIdsOf($asked));
        }

        return $userIds;
    }

    /**
     * Whether the actor may manage what belongs to the other one: it works for the same user, or owns the journal.
     */
    public function manages(Actor $actor, string $holderId): bool
    {
        $actorId = $actor->actorId();

        return $actorId === $holderId
            || User::ownsJournal($actorId)
            || $this->userOf($actor) === $this->userIdOf($holderId);
    }

    /**
     * The user behind the actor, with every actor that works for that user.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    public function idsBeside(Actor $actor): array
    {
        if ($actor instanceof ActorWithUser) {
            return $actor->relatedIds;
        }

        return $this->idsUnder($this->userOf($actor));
    }

    /**
     * The user behind the actor, with any user already loaded for this read.
     */
    public function userOf(Actor $actor): string
    {
        if ($actor instanceof ActorWithUser) {
            return $actor->userId;
        }

        return $this->userIdOf($actor->actorId());
    }

    /**
     * Loads the actor's user and that user's agents once for all the filters of a read.
     */
    public function withUser(Actor $actor): ActorWithUser
    {
        if ($actor instanceof ActorWithUser) {
            return $actor;
        }

        $userId = $this->userIdOf($actor->actorId());
        $relatedIds = $this->idsUnder($userId);

        return new ActorWithUser($actor, $userId, $relatedIds);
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

        if (! in_array($actorId, $this->users->ids(), true)) {
            return $ids;
        }

        foreach ($this->sources() as $source) {
            $ids = [...$ids, ...$source->actorIdsOf($actorId)];
        }

        return $ids;
    }

    /**
     * Whether every supplied actor is the user or works for that user.
     *
     * @param  string  $userId
     * @param  list<string>  $actorIds
     * @return bool
     */
    public function allUnder(string $userId, array $actorIds): bool
    {
        $remaining = array_values(array_diff($actorIds, [$userId]));

        if ($remaining === []) {
            return true;
        }

        if (! in_array($userId, $this->users->ids(), true)) {
            return false;
        }

        foreach ($this->sources() as $source) {
            $remaining = array_values(array_diff($remaining, $source->actorIdsUnder($userId, $remaining)));
        }

        return $remaining === [];
    }

    /**
     * The sources for the user an actor works for.
     *
     * @return iterable<ActorUserSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(ActorUserSource::class)->make();
    }
}
