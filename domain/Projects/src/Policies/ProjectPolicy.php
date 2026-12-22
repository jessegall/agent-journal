<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Models\Project;

/**
 * Who may change a project's settings: the person it belongs to, or an agent working for that person.
 */
final readonly class ProjectPolicy
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Whether the actor may change the project's settings, such as its Docker.
     */
    public function update(Actor $actor, Project $project): bool
    {
        $ownerIds = $this->agents->findMany(AgentFilters::forActors($actor->actorId()))
            ->flatMap(static fn (AgentContract $agent): array => $agent->ownerActorId->getIterator()->getArrayCopy())
            ->all();

        return in_array($project->actor_id, [$actor->actorId(), ...$ownerIds], true);
    }
}
