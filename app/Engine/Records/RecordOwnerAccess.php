<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\SubagentReader;
use App\Engine\Actors\UserActorType;
use App\Engine\Records\Contracts\OwnedRecord;

/**
 * Says who may change and delete a record that belongs to one actor: that actor, every agent above it, the agents of the
 * user it belongs to, and every user.
 */
final readonly class RecordOwnerAccess
{
    public function __construct(
        private UserActorType $userType,
        private ActorUserReader $users,
        private SubagentReader $subagents,
    ) {}

    /**
     * Whether the actor may change and delete the record; one that belongs to nobody is for users alone.
     */
    public function allowsChange(Actor $actor, OwnedRecord $record): bool
    {
        if ($this->userType->includes($actor)) {
            return true;
        }

        return $record->ownerActorId()
            ->filter($this->isOwnerOrAbove($actor->actorId(), ?))
            ->isDefined();
    }

    /**
     * Whether the agent is the owner, stands above that agent or works for that user.
     */
    private function isOwnerOrAbove(string $agentActorId, string $ownerId): bool
    {
        return $agentActorId === $ownerId
            || $this->users->userIdOf($agentActorId) === $ownerId
            || in_array($ownerId, $this->subagents->idsBelow($agentActorId), true);
    }
}
