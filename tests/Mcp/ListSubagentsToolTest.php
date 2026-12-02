<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\ListSubagentsTool;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent lists the jobs it delegated, a page at a time; one that delegated nothing lists none and gets no next page.
 */
#[TestsMcpTool(ListSubagentsTool::class)]
final class ListSubagentsToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Lead'));
    }

    public function test_an_agent_that_delegated_nothing_lists_no_job(): void
    {
        $start = $this->journal->owner()->signedStart('Loner');

        $response = $this->journal->mcpTool($start, ListSubagentsTool::NAME, []);
        $listed = json_decode((string) $response->json('result.content.0.text'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([[], null], [$listed['children'], $listed['nextCursor']]);
    }
}
