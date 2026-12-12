<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(CreateMessageTool::class)]
final class CreateMessageToolTest extends EngineTestCase
{
    public function test_a_member_writes_a_message(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(CreateMessageTool::class, ['inbox' => $inbox->id, 'body' => 'Hello'])->assertHasNoErrors();

        $this->assertDatabaseHas('messages', ['inbox_id' => $inbox->id, 'body' => 'Hello', 'number' => 1]);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $creator,
            ...$others,
        ]);
    }
}
