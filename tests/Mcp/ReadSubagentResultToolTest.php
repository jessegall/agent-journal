<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\ReadSubagentResult\ReadSubagentResultCommand;
use App\Agents\Resources\SubagentResultData;
use App\Mcp\Tools\ReadSubagentResultTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A parent reads a job's result: the tool sends the one read command and gives back the result it answers.
 */
#[TestsMcpTool(ReadSubagentResultTool::class)]
final class ReadSubagentResultToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');
        $jobId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['job_id' => $jobId, 'request_key' => 'result-1'])
            ->reply(ReadSubagentResultCommand::class, SubagentResultData::pending($jobId))
            ->expects(ReadSubagentResultCommand::class, ['jobId' => $jobId]);
    }
}
