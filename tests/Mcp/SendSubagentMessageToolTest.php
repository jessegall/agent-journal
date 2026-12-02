<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Agents\Commands\SendSubagentMessage\SendSubagentMessageCommand;
use App\Mcp\Tools\SendSubagentMessageTool;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A parent sends the child of its job what it forgot: the tool sends the one send command with the job and the text and
 * answers the message's id.
 */
#[TestsMcpTool(SendSubagentMessageTool::class)]
final class SendSubagentMessageToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Lead');
        $jobId = strtolower((string) Str::ulid());
        $messageId = strtolower((string) Str::ulid());

        return ToolCall::by($start)
            ->arguments(['job_id' => $jobId, 'body' => 'Only the app folder.', 'request_key' => 'send-1'])
            ->reply(SendSubagentMessageCommand::class, $messageId)
            ->expects(SendSubagentMessageCommand::class, ['jobId' => $jobId, 'body' => 'Only the app folder.']);
    }
}
