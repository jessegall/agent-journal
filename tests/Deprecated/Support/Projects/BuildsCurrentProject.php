<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Projects;

use App\Deprecated\Actors\ActorStore;
use App\Deprecated\Projects\CurrentProject;

/**
 * For a unit test: the project selection store over the test's own actors and agent projects.
 */
trait BuildsCurrentProject
{
    private function currentProject(ActorStore $actors): CurrentProject
    {
        return new CurrentProject($actors);
    }
}
