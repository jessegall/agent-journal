<?php

declare(strict_types=1);

namespace Tests\Deprecated\Mcp;

use App\Deprecated\Bus\CommandName;
use App\Deprecated\Mcp\Tools\OperationsReadTool;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Messages\Models\Message;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent asks what became of a write it sent under a request key; a key that never ran reads as unknown.
 */
#[TestsMcpTool(OperationsReadTool::class)]
final class OperationsReadToolTest extends McpToolEntryTestCase
{
    public function test_a_completed_write_keeps_the_fields_of_its_typed_reply(): void
    {
        $key = 'send-typed-reply';
        $start = $this->journal->owner()->signedStart('Writer');
        $this->journal->sharedInbox('Owner', 'Writer');
        $inbox = $this->journal->sharedInboxOf('Owner', 'Writer');

        $sent = $this->journal->mcpTool($start, 'messages_send', [
            'inbox_id' => $inbox->id,
            'body' => 'Draft ready.',
            'request_key' => $key,
        ]);
        $messageId = $sent->assertOk()->json('result.structuredContent.message_id');
        $this->assertIsString($messageId);

        $read = $this->journal->mcpTool($start, 'operations_read', ['request_key' => $key]);

        $read->assertOk()
            ->assertJsonPath('result.structuredContent.command', CommandName::of(SendMessageCommand::class))
            ->assertJsonPath('result.structuredContent.state', ReceiptStatus::Completed->value)
            ->assertJsonPath('result.structuredContent.result', ['type' => Message::linkType(), 'id' => $messageId]);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'))
            ->arguments(['request_key' => 'never-sent-1']);
    }
}
