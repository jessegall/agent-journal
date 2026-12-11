<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\KeyedActor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\CreateInboxTool;

#[Tests(CreateInboxTool::class)]
final class CreateInboxToolTest extends EngineTestCase
{
    public function test_an_inbox_is_created_with_its_members(): void
    {
        $actor = $this->actor();
        $member = KeyedActor::fresh();

        JournalServer::tool(CreateInboxTool::class, ['label' => 'Team', 'members' => [$member->getKey()]])->assertHasNoErrors();

        $this->assertDatabaseHas('inboxes', ['label' => 'Team']);
        $this->assertDatabaseHas('inbox_members', ['actor_id' => $member->getKey()]);
    }
}
