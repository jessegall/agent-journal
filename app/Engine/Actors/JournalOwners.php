<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Models\User;

/**
 * The actors that own the journal: they read along everywhere and manage what belongs to the whole journal.
 */
final readonly class JournalOwners
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor is an owner of the journal.
     */
    public function includes(Actor $actor): bool
    {
        return User::ownsJournal($actor->actorId());
    }

    /**
     * Whether the actor is an owner of the journal, or works for one.
     */
    public function standBehind(Actor $actor): bool
    {
        return User::ownsJournal($this->users->userIdOf($actor->actorId()));
    }

    /**
     * The actor id of every owner.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return User::query()->owners()->pluck('id')->values()->all();
    }

    /**
     * The owner the journal has longest; none before it has a user.
     *
     * @return Option<Actor>
     */
    public function first(): Option
    {
        $owner = User::query()->firstOwner()->first();

        return Option::fromValue($owner);
    }
}
