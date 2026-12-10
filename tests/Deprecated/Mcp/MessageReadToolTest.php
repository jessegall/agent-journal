<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\MessageReadTool;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\ShownMessage;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent reads one message of its inbox: the tool sends the one read command and shows the message it answers.
 */
#[TestsMcpTool(MessageReadTool::class)]
final class MessageReadToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $journal->sharedInbox('Owner', 'Planner');
        $message = $journal->postMessage('Owner', $journal->sharedInboxOf('Owner', 'Planner'), 'How far are you?');

        return ToolCall::by($start)
            ->arguments(['inbox_id' => $message->inbox_id, 'message_id' => $message->id, 'request_key' => 'read-1'])
            ->reply(ReadMessageCommand::class, ShownMessage::of($message->refresh()->asResource()))
            ->expects(ReadMessageCommand::class, ['inboxId' => $message->inbox_id, 'messageId' => $message->id]);
    }
}
