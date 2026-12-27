<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\StartedAgentSource;
use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Tells which agents work below another one.
 */
final readonly class AgentLine implements StartedAgentSource
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsBelow(string $actorId): array
    {
        return $this->agents->findMany(AgentFilters::below($actorId), new ActorIds());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorIdsAbove(string $actorId): array
    {
        return $this->agents->findMany(AgentFilters::above($actorId), new ActorIds());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startedAmong(array $actorIds): array
    {
        $filters = AgentFilters::forActors($actorIds);
        $agentIds = $this->agents->findMany($filters, new ActorIds());
        $mainIds = $this->agents->findMany($filters->withoutStarted(), new ActorIds());

        return array_values(array_diff($agentIds, $mainIds));
    }
}
