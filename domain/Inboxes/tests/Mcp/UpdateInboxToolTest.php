<?php

declare(strict_types=1);

namespace Domain\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Inboxes\Data\CreateInboxData;
use Domain\Inboxes\InboxesDomain;
use Domain\Inboxes\Mcp\Tools\UpdateInboxTool;
use Domain\Inboxes\Resources\InboxResource;

#[Tests(UpdateInboxTool::class)]
final class UpdateInboxToolTest extends EngineTestCase
{
    public function test_the_label_changes(): void
    {
        $inbox = $this->inboxWith($this->actor());

        JournalServer::tool(UpdateInboxTool::class, ['inbox' => $inbox->id, 'label' => 'Renamed'])->assertHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['id' => $inbox->id, 'label' => 'Renamed']);
    }

    private function inboxWith(Actor $creator, Actor ...$others): InboxResource
    {
        return $this->domain(InboxesDomain::class)->create($creator, new CreateInboxData('Team'), [$creator, ...$others]);
    }
}
