<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;

#[Tests(ProjectsApi::class)]
final class ProjectsApiTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_connection_says_the_state_of_the_newest_copy_of_the_files(): void
    {
        $this->actor();

        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '']));
        $project = $projects->findOrFail($created->id);
        $older = $this->volumeStorage($project, 'journal-older-copy');

        $this->volumeStorage($project, 'journal-newer-copy');

        $this->recordReady($older);

        $connection = $projects->connectionOf($project->id);

        $this->assertSame(ProjectStorageStatus::NotChecked->label(), $connection->copyState);
    }

    public function test_the_connection_of_a_project_without_a_copy_says_so(): void
    {
        $this->actor();

        $projects = $this->domain(ProjectsApi::class);
        $created = $projects->create(CreateProjectData::from(['name' => 'Atlas', 'folder' => '']));

        $connection = $projects->connectionOf($created->id);

        $this->assertSame(__('projects.project_connection.no_copy'), $connection->copyState);
    }
}
