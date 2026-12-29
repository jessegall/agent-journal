<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Mcp\Tools\ChangeProjectDockerTool;
use Domain\Projects\Tests\Support\SeedsProjects;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChangeProjectDockerTool::class)]
final class ChangeProjectDockerToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsProjects;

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

        $this->actor();

        $change = [
            'project' => $project->id,
            'action' => 'disable',
        ];

        $this->asActor($this->agentActor(), fn () => JournalServer::tool(ChangeProjectDockerTool::class, $change)
            ->assertHasErrors());

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'is_docker_allowed' => true]);

        JournalServer::tool(ChangeProjectDockerTool::class, $change)->assertHasNoErrors();
    }
}
