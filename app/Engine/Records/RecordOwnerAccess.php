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
 * Who may change and delete a record that belongs to one actor: that actor, every agent above it, the agents of the
 * user it belongs to, and every user. The agents below that actor only change it.
 */
final readonly class RecordOwnerAccess
{
    public function __construct(
        private UserActorType $userType,
        private ActorUserReader $users,
        private StartedAgentReader $startedAgents,
    ) {}

    /**
     * Whether the actor may change a record of the owner: who decides about it, and the agents below its owner.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $ownerId
     * @return bool
     */
    public function allowsChange(Actor $actor, Option $ownerId = new None()): bool
    {
        if ($this->decidesAbout($actor, $ownerId)) {
            return true;
        }

        $aboveIds = $this->startedAgents->idsAbove($actor->actorId());

        return $ownerId->filter(static fn (string $id): bool => in_array($id, $aboveIds, true))->isDefined();
    }

    /**
     * Whether the actor decides about a record of the owner, such as deleting it; one that belongs to nobody is for
     * users alone.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $ownerId
     * @return bool
     */
    public function decidesAbout(Actor $actor, Option $ownerId = new None()): bool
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
            || in_array($agentActorId, $this->startedAgents->idsAbove($ownerId), true);
    }
}
