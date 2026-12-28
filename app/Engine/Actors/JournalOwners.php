<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Models\User;
use Illuminate\Container\Attributes\Scoped;

/**
 * The actors that own the journal: they read along everywhere and manage what belongs to the whole journal.
 */
#[Scoped]
final class JournalOwners
{
    /**
     * Whether each actor that was asked about is an owner, by its id.
     *
     * @var array<string, bool>
     */
    private array $known = [];

    public function __construct(private readonly ActorUserReader $users) {}

    /**
     * Whether the actor is an owner of the journal.
     */
    public function includes(Actor $actor): bool
    {
        return $this->owns($actor->actorId());
    }

    /**
     * Whether the actor is an owner of the journal, or works for one.
     */
    public function standBehind(Actor $actor): bool
    {
        return $this->owns($this->users->userIdOf($actor->actorId()));
    }

    /**
     * Has every answer looked up again, after the role of a user changed.
     */
    public function forget(): void
    {
        $this->known = [];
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
        $owners = User::query()->firstOwner()->get();

        return Option::fromValue($owners->first());
    }

    /**
     * Whether the actor with the id is an owner, looked up once in a request.
     */
    private function owns(string $actorId): bool
    {
        return $this->known[$actorId] ??= User::ownsJournal($actorId);
    }
}
