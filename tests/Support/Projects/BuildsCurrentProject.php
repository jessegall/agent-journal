<?php

declare(strict_types=1);

namespace Tests\Support\Projects;

use App\Actors\ActorStore;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\CurrentProject;

/**
 * For a unit test: the project selection store over the test's own actors and agent projects.
 */
trait BuildsCurrentProject
{
    private function currentProject(ActorStore $actors, AgentProjects $agents): CurrentProject
    {
        return new CurrentProject($actors, $agents);
    }
}
