<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveInboxMemberTool::class)]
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

    public function test_a_member_who_does_not_own_the_chat_is_refused(): void
    {
        $owner = $this->newActor();
        $member = $this->newActor();
        $inbox = $this->inboxWith($owner, $this->actor(), $member);

        JournalServer::tool(RemoveInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->actorId(),
        ])->assertHasErrors();

        $this->assertDatabaseHas('inbox_members', ['actor_id' => $member->actorId()]);
    }
}
