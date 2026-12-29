<?php

declare(strict_types=1);

namespace Domain\Plans\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ActorIds;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Finds the root actor under which an owner's plans are listed.
 */
final readonly class PlanMainActorReader
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The user's own id or the main actor id above an agent.
     */
    public function mainActorIdOf(Actor $owner): string
    {
        $ownerId = $owner->actorId();

        $filters = AgentFilters::withAncestors([$ownerId])->withoutParent();
        $mainActorIds = $this->agents->findMany($filters, new ActorIds());

        return $mainActorIds[0] ?? $ownerId;
    }
}
