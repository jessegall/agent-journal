<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Projects\Models\Project;
use Illuminate\Support\Collection;

/**
 * Who may change a project's settings: the person it belongs to, or an agent working for that person, also when another
 * agent of that person made it.
 */
final readonly class ProjectPolicy
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Whether the actor may change the project's settings, such as its Docker.
     */
    public function update(Actor $actor, Project $project): bool
    {
        $agents = $this->agents->findMany(AgentFilters::forActors([$actor->actorId(), $project->actor_id]));

        return self::ownerIdAmong($agents, $actor->actorId()) === self::ownerIdAmong($agents, $project->actor_id);
    }

    /**
     * Whether the actor may work in the project, choose a folder for its work and make a backup: everyone may, as all
     * users of the journal share its projects.
     */
    public function use(Actor $actor, Project $project): bool
    {
        return true;
    }

    /**
     * Whether the actor may delete the project.
     */
    public function delete(Actor $actor, Project $project): bool
    {
        return $this->update($actor, $project);
    }

    /**
     * The person an actor works for: the owner of the agent it is, or the actor itself.
     *
     * @param  Collection<string, covariant AgentContract>  $agents
     * @param  string  $actorId
     * @return string
     */
    private static function ownerIdAmong(Collection $agents, string $actorId): string
    {
        return Option::fromValue($agents->firstWhere('actorId', $actorId))
            ->flatMap(static fn (AgentContract $agent): Option => $agent->ownerActorId)
            ->getOrElse($actorId);
    }
}
