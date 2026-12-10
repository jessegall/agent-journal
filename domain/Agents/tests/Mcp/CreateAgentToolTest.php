<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Agents\Mcp\Tools\CreateAgentTool;

#[Tests(CreateAgentTool::class)]
final class CreateAgentToolTest extends EngineTestCase
{
    public function test_an_actor_becomes_an_agent(): void
    {
        $participant = $this->domain(ActorsDomain::class)->create($this->actor());

        JournalServer::tool(CreateAgentTool::class, ['actor' => $participant->id, 'name' => 'Ada'])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['actor_id' => $participant->id, 'name' => 'Ada']);
    }
}
