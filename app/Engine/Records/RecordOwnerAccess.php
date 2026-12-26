<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\StartedAgentReader;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Says who may change and delete a record that belongs to one actor: that actor, every agent above it, the agents of the
 * user it belongs to, and every user.
 */
final readonly class RecordOwnerAccess
{
    public function __construct(
        private UserActorType $userType,
        private ActorUserReader $users,
        private StartedAgentReader $startedAgents,
    ) {}

    /**
     * Whether the actor may change and delete a record of the owner; one that belongs to nobody is for users alone.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $ownerId
     * @return bool
     */
    public function allowsChange(Actor $actor, Option $ownerId = new None()): bool
    {
        if ($this->userType->includes($actor)) {
            return true;
        }

        return $ownerId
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
            || in_array($ownerId, $this->startedAgents->idsBelow($agentActorId), true);
    }
}
