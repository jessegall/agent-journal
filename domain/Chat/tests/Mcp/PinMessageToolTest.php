<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Mcp;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\PinMessage\PinMessageCommand;
use Domain\Chat\Mcp\Tools\PinMessageTool;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(PinMessageTool::class)]
final class PinMessageToolTest extends McpToolEntryTestCase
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
            ->expects(PinMessageCommand::class, ['inboxId' => $inbox->id, 'messageId' => $message->id]);
    }
}
