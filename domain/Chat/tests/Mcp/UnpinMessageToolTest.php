<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\UnpinMessage\UnpinMessageCommand;
use Domain\Chat\Mcp\Tools\UnpinMessageTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(UnpinMessageTool::class)]
final class UnpinMessageToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ChatDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $inbox = $journal->sharedInbox('Owner', 'Builder')->sharedInboxOf('Owner', 'Builder');
        $message = $journal->postMessage('Owner', $inbox, 'Check the release.');

        return ToolCall::by($start)
            ->arguments(['inbox_id' => $inbox->id, 'message_id' => $message->id, 'request_key' => 'tool-1'])
            ->expects(UnpinMessageCommand::class, ['inboxId' => $inbox->id, 'messageId' => $message->id]);
    }
}
