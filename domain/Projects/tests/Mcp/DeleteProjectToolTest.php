<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\DeleteProjectTool;
use Domain\Projects\ProjectsStore;
use Domain\Projects\Resources\ProjectResource;

#[Tests(DeleteProjectTool::class)]
final class DeleteProjectToolTest extends EngineTestCase
{
    public function test_the_project_goes(): void
    {
        $project = $this->project();

        JournalServer::tool(DeleteProjectTool::class, ['project' => $project->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('projects', ['id' => $project->id]);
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
