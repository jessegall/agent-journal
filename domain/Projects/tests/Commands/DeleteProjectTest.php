<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\ProjectsStore;
use Domain\Projects\Resources\ProjectResource;

#[Tests(DeleteProjectCommand::class)]
final class DeleteProjectTest extends EngineTestCase
{
    public function test_the_project_goes(): void
    {
        $project = $this->project();
        $this->recordEvents();

        $this->dispatch(new DeleteProjectCommand($project->id));

        $this->assertDatabaseCount('projects', 0);
        $this->assertRaised(ProjectDeleted::class);
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsStore::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
