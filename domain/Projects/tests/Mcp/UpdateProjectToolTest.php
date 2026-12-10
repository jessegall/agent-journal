<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\ProjectsDomain;
use Domain\Projects\Resources\ProjectResource;

#[Tests(UpdateProjectTool::class)]
final class UpdateProjectToolTest extends EngineTestCase
{
    public function test_the_project_changes(): void
    {
        $project = $this->project();

        JournalServer::tool(UpdateProjectTool::class, ['project' => $project->id, 'name' => 'Agent journal 6'])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['id' => $project->id, 'name' => 'Agent journal 6']);
    }

    private function project(): ProjectResource
    {
        return $this->domain(ProjectsDomain::class)->create($this->actor(), new CreateProjectData('Agent journal', '/Users/someone/projects/agent-journal'));
    }
}
