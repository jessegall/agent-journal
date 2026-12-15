<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[Tests(UpdateInboxTool::class)]
final class UpdateInboxToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(UpdateInboxTool::class, ['inbox' => $inbox->id, 'label' => 'Renamed'])->assertHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Renamed']);
    }
}
