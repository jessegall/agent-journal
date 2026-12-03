<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\WaitForSubagents\WaitForSubagentsCommand;
use App\Agents\Resources\SubagentResultData;
use App\Agents\Data\SubagentResultsData;
use App\Mcp\Tools\WaitForSubagentsTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A parent waits on its jobs: the tool sends the one wait command and gives back each result in order.
 */
#[TestsMcpTool(WaitForSubagentsTool::class)]
final class WaitForSubagentsToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');
        $jobId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['job_ids' => [$jobId], 'request_key' => 'wait-1'])
            ->reply(
                WaitForSubagentsCommand::class,
                SubagentResultsData::from(['results' => [SubagentResultData::pending($jobId)]]),
            )
            ->expects(WaitForSubagentsCommand::class, ['jobIds' => [$jobId]]);
    }
}
