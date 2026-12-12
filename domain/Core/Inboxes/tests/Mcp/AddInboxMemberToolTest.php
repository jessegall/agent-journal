<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\AddInboxMemberTool;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(AddInboxMemberTool::class)]
final class AddInboxMemberToolTest extends EngineTestCase
{
    public function test_an_actor_is_added(): void
    {
        $inbox = $this->inboxWith($this->actor());
        $member = $this->newActor();

        JournalServer::tool(AddInboxMemberTool::class, [
            'inbox' => $inbox->id,
            'member' => $member->getKey(),
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('inbox_members', ['inbox_id' => $inbox->id, 'actor_id' => $member->getKey()]);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $creator,
            ...$others,
        ]);
    }
}
