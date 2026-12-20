<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\RenameInboxTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(RenameInboxTool::class)]
final class RenameInboxToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(RenameInboxTool::class, [
            'inbox' => $inbox->id,
            'label' => 'Renamed',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inboxes', [
            'id' => $inbox->id,
            'label' => 'Renamed',
        ]);
    }
}
