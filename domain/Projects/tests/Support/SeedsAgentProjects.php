<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectCheckout;

/**
 * Seeds an agent that holds several projects, the last one given being the one it works in.
 */
trait SeedsAgentProjects
{
    use SeedsAccounts;
    use SeedsStorage;

    /**
     * An agent with the ready folder of each project, given one after the other.
     */
    private function agentWithProjects(Project ...$projects): AgentResource
    {
        $agent = $this->agentOn($this->codexAccount('Agent'));
        $actor = $this->domain(ActorsApi::class)->findOrFail($agent->actorId);

        foreach ($projects as $project) {
            $this->asActor(
                $actor,
                fn () => $this->readyCopy($project, $this->agentsDocker(), FolderMode::ProjectFolder),
            );
        }

        $this->agentsDocker();

        return $agent;
    }

    /**
     * The checkouts the agent holds, the one it works in first.
     *
     * @param  AgentResource  $agent
     * @return list<ProjectCheckout>
     */
    private function checkoutsOf(AgentResource $agent): array
    {
        return array_values(ProjectCheckout::query()->activeOf($agent->actorId)->get()->all());
    }
}
