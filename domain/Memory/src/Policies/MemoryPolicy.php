<?php

declare(strict_types=1);

namespace Domain\Memory\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordOwnerAccess;
use Domain\Memory\Models\Memory;

/**
 * A memory is for the agent that keeps it, and for the user that agent works for.
 */
final readonly class MemoryPolicy
{
    public function __construct(private ActorUserReader $users, private RecordOwnerAccess $owners) {}

    /**
     * Whether the actor may read the memory.
     */
    public function view(Actor $actor, Memory $memory): bool
    {
        return $this->users->manages($actor, $memory->actor_id);
    }

    /**
     * Whether the actor may change the memory: an agent its own and those of its child agents.
     */
    public function update(Actor $actor, Memory $memory): bool
    {
        return $this->view($actor, $memory) && $this->owners->allowsChange($actor, $memory->ownerActorId());
    }

    /**
     * Whether the actor may delete the memory.
     */
    public function delete(Actor $actor, Memory $memory): bool
    {
        return $this->update($actor, $memory);
    }
}
