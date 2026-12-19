<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Mcp\Tools\UpdateProjectTool;
use Domain\Projects\Resources\ProjectResource;

#[ToolTest(UpdateProjectTool::class)]
final class UpdateProjectToolTest extends EngineTestCase
{
    private const string SAMPLE_AGENT_JOURNAL_6 = 'Agent journal 6';

    public function test_the_project_changes(): void
    {
        $project = $this->project();

        JournalServer::tool(UpdateProjectTool::class, [
            'project' => $project->id,
            'name' => self::SAMPLE_AGENT_JOURNAL_6,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'name' => self::SAMPLE_AGENT_JOURNAL_6,
        ]);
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
