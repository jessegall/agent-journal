<?php

declare(strict_types=1);

namespace Domain\Integrations\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Who may set which services an agent uses: the user it works for, an owner of the journal, or an agent above it. Never
 * the agent itself.
 */
final class AgentServiceLimitPolicy
{
    public function __construct(private ActorUserReader $users, private AgentsApi $agents) {}

    /**
     * Whether the actor may set the list of the agent.
     */
    public function limit(Actor $actor, AgentContract $agent): bool
    {
        if ($actor->actorId() === $agent->actorId) {
            return false;
        }

        if (new UserActorType()->includes($actor)) {
            return $this->users->manages($actor, $agent->ownerActorId->getOrElse($agent->actorId));
        }

        return $this->agents->exists(AgentFilters::above($agent->actorId)->amongActors([$actor->actorId()]));
    }
}
