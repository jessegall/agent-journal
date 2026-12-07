<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Mcp\Tools\OperationsReadTool;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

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

        $command = new SendMessageCommand($inbox->id, 'Draft ready.');
        $reply = $this->journal->actAsAgentIds($start->agent->id, $start->session->id)->run($command, $key)->get();
        $response = $this->journal->mcpTool($start, 'operations_read', ['request_key' => $key]);

        $response->assertOk()->assertJsonPath('result.structuredContent.result', $reply->toArray());
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'))
            ->arguments(['request_key' => 'never-sent-1']);
    }
}
