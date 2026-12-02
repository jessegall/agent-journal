<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Mcp\Tools\SubmitSubagentReportTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A child reports on its job: the tool sends the one report command and names the report's message.
 */
#[TestsMcpTool(SubmitSubagentReportTool::class)]
final class SubmitSubagentReportToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Reader');
        $jobId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['job_id' => $jobId, 'body' => 'Done.', 'request_key' => 'report-1'])
            ->reply(SubmitSubagentReportCommand::class, (string) Str::ulid())
            ->expects(SubmitSubagentReportCommand::class, ['jobId' => $jobId, 'body' => 'Done.']);
    }
}
