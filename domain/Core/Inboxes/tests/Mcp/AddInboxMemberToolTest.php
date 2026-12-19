<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(AddInboxMemberTool::class)]
final class AddInboxMemberToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $member = $this->newActor();

        JournalServer::tool(AddInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->actorId(),
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inbox_members', [
            'inbox_id' => $inbox->id,
            'actor_id' => $member->actorId(),
        ]);
    }
}
