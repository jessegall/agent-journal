<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Mcp\Tools\StopSubagentTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A parent stops a job: the tool sends the one stop command and names the outcome the job holds.
 */
#[TestsMcpTool(StopSubagentTool::class)]
final class StopSubagentToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');
        $jobId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['job_id' => $jobId, 'request_key' => 'stop-1'])
            ->reply(StopSubagentCommand::class, SubagentOutcomeType::Cancelled->value)
            ->expects(StopSubagentCommand::class, ['jobId' => $jobId]);
    }
}
