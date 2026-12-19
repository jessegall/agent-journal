<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(CreateMessageTool::class)]
final class CreateMessageToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_writes_a_message(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(CreateMessageTool::class, [
            'inbox' => $inbox->id,
            'body' => 'Hello',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inbox->id,
            'body' => 'Hello',
            'number' => 1,
        ]);
    }

    public function test_a_message_answers_another_by_its_number(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $question = $this->domain(InboxesApi::class)->send($inbox->id, 'Ready?');

        JournalServer::tool(CreateMessageTool::class, [
            'inbox' => $inbox->id,
            'body' => 'Yes',
            'repliesToMessage' => $question->number,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('messages', [
            'body' => 'Yes',
            'replies_to_message_id' => $question->id,
        ]);
    }
}
