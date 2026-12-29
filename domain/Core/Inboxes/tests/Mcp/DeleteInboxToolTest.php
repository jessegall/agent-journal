<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteInboxTool::class)]
final class DeleteInboxToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_inbox_goes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(DeleteInboxTool::class, ['inbox' => $inbox->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('inboxes', ['id' => $inbox->id]);
    }

    public function test_a_member_who_does_not_own_the_chat_cannot_delete_it(): void
    {
        $member = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->inboxWith($this->newActor(), $member, $agent);

        $this->asActor($agent, fn () => JournalServer::tool(DeleteInboxTool::class, ['inbox' => $inbox->id])
            ->assertHasErrors());

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id]);

        JournalServer::tool(DeleteInboxTool::class, ['inbox' => $inbox->id])->assertHasNoErrors();
    }
}
