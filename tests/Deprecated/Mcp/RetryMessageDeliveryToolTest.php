<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Mcp\Tools\RetryMessageDeliveryTool;
use App\Messages\Commands\RetryDelivery\RetryDeliveryCommand;
use Carbon\CarbonImmutable;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(RetryMessageDeliveryTool::class)]
final class RetryMessageDeliveryToolTest extends McpToolEntryTestCase
{
    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $inbox = $journal->sharedInbox('Owner', 'Builder')->sharedInboxOf('Owner', 'Builder');
        $message = $journal->postMessage('Builder', $inbox, 'Check the release.');
        $message->failDelivery('The delivery failed.', CarbonImmutable::now());

        return ToolCall::by($start)
            ->arguments(['inbox_id' => $message->inbox_id, 'message_id' => $message->id, 'request_key' => 'tool-1'])
            ->expects(RetryDeliveryCommand::class, ['inboxId' => $message->inbox_id, 'messageId' => $message->id]);
    }
}
