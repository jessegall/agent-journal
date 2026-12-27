<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\RenameInboxTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RenameInboxTool::class)]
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

    public function test_a_member_who_does_not_own_the_chat_cannot_rename_it(): void
    {
        $inbox = $this->inboxWith($this->newActor(), $this->actor());

        JournalServer::tool(RenameInboxTool::class, [
            'inbox' => $inbox->id,
            'label' => 'Renamed',
        ])->assertHasErrors();

        $this->assertDatabaseMissing('inboxes', ['label' => 'Renamed']);
    }
}
