<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;

/**
 * The person an actor works for: an agent's owner, or the actor itself.
 */
final readonly class AgentOwners
{
    /**
     * The actor id of the person the actor works for.
     */
    public function ownerIdOf(Actor $actor): string
    {
        return Agent::query()->where('actor_id', $actor->actorId())->option()
            ->flatMap(static fn (Agent $agent): Option => Option::fromValue($agent->owner_actor_id))
            ->getOrElse($actor->actorId());
    }
}
