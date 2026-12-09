<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Tools\MessageReadUnreadTool;
use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
use App\Messages\ShownMessage;
use App\Messages\ShownMessageList;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent reads every message it has not read yet: the tool sends the one read command and shows them oldest first.
 * A read-only subagent sees it too, as its brief waits in the inbox it shares with its parent.
 */
#[TestsMcpTool(MessageReadUnreadTool::class)]
final class MessageReadUnreadToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');
        $journal->sharedInbox('Owner', 'Planner');
        $message = $journal->postMessage('Owner', $journal->sharedInboxOf('Owner', 'Planner'), 'How far are you?');

        return ToolCall::by($start)
            ->arguments(['request_key' => 'unread-1'])
            ->reply(ReadUnreadMessagesCommand::class, new ShownMessageList([ShownMessage::of($message->refresh()->asResource())]))
            ->expects(ReadUnreadMessagesCommand::class);
    }

    public function test_a_read_only_subagent_reads_its_brief_with_it(): void
    {
        $start = $this->journal->owner()->signedStart('Counter', DiscoveryProfile::ReadOnlySubagent->value);
        $this->journal->heartbeatOf($start)->recordCommands()->recorderReplies([
            ReadUnreadMessagesCommand::class => new ShownMessageList([]),
        ]);

        $response = $this->journal->mcpTool($start, 'messages_read_unread', ['request_key' => 'unread-2']);

        $this->assertFalse($response->json('result.isError'), (string) $response->getContent());
        $this->journal->assertDispatched(ReadUnreadMessagesCommand::class);
    }
}
