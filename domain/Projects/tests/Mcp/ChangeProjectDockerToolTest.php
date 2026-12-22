<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\ChangeProjectDockerTool;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\ProjectResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ChangeProjectDockerTool::class)]
final class ChangeProjectDockerToolTest extends EngineTestCase
{
    public function test_the_person_the_project_belongs_to_switches_its_docker_off(): void
    {
        $project = $this->project();

        JournalServer::tool(ChangeProjectDockerTool::class, [
            'project' => $project->id,
            'action' => 'disable',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'is_docker_allowed' => false]);
    }

    public function test_someone_the_project_does_not_belong_to_is_refused(): void
    {
        $project = $this->project();
        Project::query()->whereKey($project->id)->update(['actor_id' => $this->newActor()->actorId()]);

        JournalServer::tool(ChangeProjectDockerTool::class, [
            'project' => $project->id,
            'action' => 'disable',
        ])->assertHasErrors();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'is_docker_allowed' => true]);
    }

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
