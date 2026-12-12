<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\RemoveInboxMemberTool;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(RemoveInboxMemberTool::class)]
final class RemoveInboxMemberToolTest extends EngineTestCase
{
    public function test_a_member_is_removed(): void
    {
        $member = $this->newActor();
        $inbox = $this->inboxWith($this->actor(), $member);

        JournalServer::tool(RemoveInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->getKey(),
        ])->assertHasNoErrors();

        $this->assertDatabaseMissing('inbox_members', ['actor_id' => $member->getKey()]);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $creator,
            ...$others,
        ]);
    }
}
