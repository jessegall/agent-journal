<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Actors\Contracts\ActorNameSource;
use Domain\Core\Agents\Models\Agent;

/**
 * The names of the agents, by the id of the actor each one is.
 */
final readonly class AgentNameSource implements ActorNameSource
{
    public function namesOf(array $actorIds): array
    {
        return Agent::query()->ofActorIds($actorIds)->pluck('name', 'actor_id')->all();
    }
}
