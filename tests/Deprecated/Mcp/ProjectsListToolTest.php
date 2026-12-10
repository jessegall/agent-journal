<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\ProjectsListTool;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\NoProject;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * Every project of the owner is listed for an agent, with the one it works in, even when it works in none.
 */
#[TestsMcpTool(ProjectsListTool::class)]
final class ProjectsListToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'));
    }

    public function test_an_agent_in_scratch_still_lists_every_project(): void
    {
        TestProjectFactory::local();
        $start = $this->journal->owner()->signedStart('Loose', project: new NoProject());

        $response = $this->journal->mcpTool($start, 'projects_list', []);
        $listed = json_decode((string) $response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotSame([], $listed['projects']);
        $this->assertSame([null], array_values(array_unique(array_column($listed['projects'], 'folder'))));
        $this->assertSame([false], array_values(array_unique(array_column($listed['projects'], 'current'))));
    }
}
