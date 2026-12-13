<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\StorageType;
use Domain\Projects\Events\ProjectDeleted;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\ProjectsApi;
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

    public function test_a_project_that_keeps_files_in_a_volume_stays_and_says_why(): void
    {
        $project = $this->project();
        $model = $this->domain(ProjectsApi::class)->findOrFail($project->id);

        $model->createStorage(StorageType::Volume, 'journal-atlas');

        $this->expectExceptionObject(ProjectRefused::holdsVolumes(['journal-atlas']));

        try {
            $this->dispatch(new DeleteProjectCommand($project->id));
        } finally {
            $this->assertDatabaseHas('project_storage', ['location' => 'journal-atlas']);
        }
    }

    private function project(): ProjectResource
    {
        $this->actor();

        return $this->domain(ProjectsApi::class)->create(CreateProjectData::from([
            'name' => 'Agent journal',
            'folder' => '/Users/someone/projects/agent-journal',
        ]));
    }
}
