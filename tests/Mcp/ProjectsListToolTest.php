<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\ProjectsListTool;
use App\Projects\Values\NoProject;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * Every project of the owner is listed for an agent, with its access to each and the one it works in, even when
 * every project is off for it.
 */
#[TestsMcpTool(ProjectsListTool::class)]
final class ProjectsListToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'));
    }

    public function test_an_agent_with_every_project_off_still_lists_them_all(): void
    {
        TestProjects::local();
        $start = $this->journal->owner()->signedStart('Loose', project: new NoProject());

        $response = $this->journal->mcpTool($start, 'projects_list', []);
        $listed = json_decode((string) $response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertNotSame([], $listed['projects']);
        $this->assertSame(['off'], array_values(array_unique(array_column($listed['projects'], 'access'))));
        $this->assertSame([false], array_values(array_unique(array_column($listed['projects'], 'current'))));
    }
}
