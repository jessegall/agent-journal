<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use App\Messages\Models\Message;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\ReactToMessage\ReactToMessageCommand;
use Domain\Chat\Mcp\Tools\MessageReactionTool;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent reacts with one emoji to a message in its chat with the owner.
 */
#[TestsMcpTool(MessageReactionTool::class)]
final class MessageReactionToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $chats = $journal->fixtures(ChatFixtureBuilder::class)->pairChatBetween('Owner', 'Builder');
        $message = $journal->postMessage('Owner', $chats->pairChatOf('Owner', 'Builder'), 'The build is green.');

        return ToolCall::by($start)
            ->arguments(['inbox_id' => $message->inbox_id, 'message_id' => $message->id, 'emoji' => '👍', 'request_key' => 'react-1'])
            ->reply(ReactToMessageCommand::class, RecordIdentity::read(new Message()->getMorphClass(), strtolower((string) Str::ulid())))
            ->expects(ReactToMessageCommand::class, ['inboxId' => $message->inbox_id, 'messageId' => $message->id, 'emoji' => '👍']);
    }
}
