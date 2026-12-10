<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\MessageSendTool;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent sends a message into its inbox: the tool sends the one send command and names the message it made.
 */
#[TestsMcpTool(MessageSendTool::class)]
final class MessageSendToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $journal->sharedInbox('Owner', 'Planner');
        $inbox = $journal->sharedInboxOf('Owner', 'Planner');

        return ToolCall::by($start)
            ->arguments(['inbox_id' => $inbox->id, 'body' => 'Half way.', 'request_key' => 'send-1'])
            ->reply(SendMessageCommand::class, RecordIdentity::read(new Message()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(SendMessageCommand::class, ['inboxId' => $inbox->id, 'body' => 'Half way.']);
    }
}
