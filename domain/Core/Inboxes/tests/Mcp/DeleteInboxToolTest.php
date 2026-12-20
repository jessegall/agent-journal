<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteInboxTool::class)]
final class DeleteInboxToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_inbox_goes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(DeleteInboxTool::class, ['inbox' => $inbox->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('inboxes', ['id' => $inbox->id]);
    }
}
