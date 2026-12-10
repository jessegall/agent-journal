<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Mcp\Tools\CreateProjectTool;

#[Tests(CreateProjectTool::class)]
final class CreateProjectToolTest extends EngineTestCase
{
    public function test_a_project_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProjectTool::class, ['name' => 'Agent journal', 'folder' => '/Users/someone/projects/agent-journal'])->assertHasNoErrors();

        $this->assertDatabaseHas('projects', ['name' => 'Agent journal']);
    }
}
