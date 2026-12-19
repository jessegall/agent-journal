<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;

#[ToolTest(RemoveInboxMemberTool::class)]
final class RemoveInboxMemberToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_is_removed(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $member);

        JournalServer::tool(RemoveInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->actorId(),
        ])->assertHasNoErrors();

        $this->assertDatabaseMissing('inbox_members', ['actor_id' => $member->actorId()]);
    }
}
