<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\DeleteInboxTool;
use Domain\Core\Inboxes\Resources\InboxResource;

#[Tests(DeleteInboxTool::class)]
final class DeleteInboxToolTest extends EngineTestCase
{
    public function test_the_inbox_goes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(DeleteInboxTool::class, ['inbox' => $inbox->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('inboxes', ['id' => $inbox->id]);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [
            $creator,
            ...$others,
        ]);
    }
}
