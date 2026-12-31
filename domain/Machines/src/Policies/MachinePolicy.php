<?php

declare(strict_types=1);

namespace Domain\Machines\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Actors\UserActorType;
use Domain\Machines\Models\Machine;

/**
 * A user manages their own machines, and a journal owner may remove any machine.
 */
#[DecidesForUsers]
final readonly class MachinePolicy
{
    public function __construct(
        private UserActorType $users,
        private ActorUserReader $owners,
        private JournalOwners $journalOwners,
    ) {}

    /**
     * Whether the actor can offer a line from Settings.
     */
    public function create(Actor $actor): bool
    {
        return $this->users->includes($actor);
    }

    /**
     * Whether the record belongs to the actor's user.
     */
    public function view(Actor $actor, Machine $machine): bool
    {
        return $this->owners->userIdOf($actor->actorId()) === $machine->actor_id;
    }

    /**
     * Whether the user owns this machine and may change its limit.
     */
    public function update(Actor $actor, Machine $machine): bool
    {
        return $actor->actorId() === $machine->actor_id && $this->users->includes($actor);
    }

    /**
     * Whether the actor may remove the entry and revoke its key.
     */
    public function delete(Actor $actor, Machine $machine): bool
    {
        return $actor->actorId() === $machine->actor_id || $this->journalOwners->includes($actor);
    }
}
