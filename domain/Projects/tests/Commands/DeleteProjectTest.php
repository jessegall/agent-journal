<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Resources\ProjectResource;

#[Tests(DeleteProjectCommand::class)]
final class DeleteProjectTest extends EngineTestCase
{
    public function test_the_project_goes(): void
    {
        $project = $this->project();
        $this->recordEvents();

        $this->dispatch(new DeleteProjectCommand($this->actor()->getKey(), $project->id));

        $this->assertDatabaseCount('projects', 0);
        $this->assertRaised(ProjectDeleted::class);
    }

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsDomain::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
