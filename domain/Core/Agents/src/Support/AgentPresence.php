<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorPresenceSource;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * Gives the agents that are still there. One that was cleaned up is not, unless the agent above keeps it.
 */
final readonly class AgentPresence implements ActorPresenceSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function presentAmong(array $actorIds): array
    {
        return Agent::query()->forActorIds($actorIds)->retained()->textsOf('actor_id');
    }
}
