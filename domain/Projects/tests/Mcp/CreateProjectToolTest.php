<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\CreateProjectTool;

#[ToolTest(CreateProjectTool::class)]
final class CreateProjectToolTest extends EngineTestCase
{
    private const string SAMPLE_AGENT_JOURNAL = 'Agent journal';

    public function test_a_project_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProjectTool::class, [
            'name' => self::SAMPLE_AGENT_JOURNAL,
            'folder' => '/Users/someone/projects/agent-journal',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => self::SAMPLE_AGENT_JOURNAL]);
    }
}
