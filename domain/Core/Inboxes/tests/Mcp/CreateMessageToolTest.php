<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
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
}
