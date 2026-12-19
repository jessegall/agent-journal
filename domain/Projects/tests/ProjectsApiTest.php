<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts\Projects;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(ProjectsApi::class)]
final class ProjectsApiTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_connection_says_the_state_of_the_newest_copy_of_the_files(): void
    {
        $this->actor();

        $this->agentsDocker();

        $projects = $this->domain(Projects::class);
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));
        $project = Project::query()->findOrFail($created->id);
        $older = $this->volumeStorage($project);

        $this->volumeStorage($project);

        $this->recordReady($older);

        $connection = $projects->connectionOf($project->id);

        $this->assertSame(ProjectStorageStatus::NotChecked->label(), $connection->copyState);
    }

    public function test_the_connection_of_a_project_without_a_copy_says_so(): void
    {
        $this->actor();

        $projects = $this->domain(Projects::class);
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));

        $connection = $projects->connectionOf($created->id);

        $this->assertSame(__('projects.project_connection.no_copy'), $connection->copyState);
    }
}
