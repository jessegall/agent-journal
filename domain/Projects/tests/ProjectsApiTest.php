<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Contracts;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectFilters;
use Domain\Projects\ProjectsApi;
use Domain\Projects\Tests\Support\SeedsStorage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectsApi::class)]
final class ProjectsApiTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_connection_says_the_state_of_the_newest_copy_of_the_files(): void
    {
        $this->actor();

        $this->agentsDocker();

        $projects = $this->domain(Contracts\ProjectsApi::class);
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));
        $project = Project::query()->findOrFail($created->id);
        $older = $this->volumeStorage($project);

        $this->volumeStorage($project);

        $this->recordReady($older);

        $found = $projects->findMany(ProjectFilters::all()->withConnection()->only($project->id))->sole();

        $this->assertSame(ProjectStorageStatus::NotChecked->label(), $found->copyState());
    }

    public function test_the_connection_of_a_project_without_a_copy_says_so(): void
    {
        $this->actor();

        $projects = $this->domain(Contracts\ProjectsApi::class);
        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));

        $found = $projects->findMany(ProjectFilters::all()->withConnection()->only($created->id))->sole();

        $this->assertSame(__('projects.resource.no_copy'), $found->copyState());
    }

    public function test_a_fact_of_a_project_that_was_not_asked_for_is_refused(): void
    {
        $this->actor();

        $created = $this->dispatch(new CreateProjectCommand(CreateProjectData::new(name: 'Atlas')));
        $found = $this->domain(Contracts\ProjectsApi::class)->findOrFailById($created->id);

        $this->expectException(RelationNotSelected::class);

        $found->linkedFolder();
    }
}
