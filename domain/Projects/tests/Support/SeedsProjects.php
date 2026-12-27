<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\ProjectResource;

/**
 * Seeds a project of the signed-in actor.
 */
trait SeedsProjects
{
    /**
     * A new project with a folder.
     */
    private function project(): ProjectResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateProjectCommand(
                CreateProjectData::new(name: 'Agent journal', folder: '/Users/someone/projects/agent-journal'),
            ),
        );
    }
}
