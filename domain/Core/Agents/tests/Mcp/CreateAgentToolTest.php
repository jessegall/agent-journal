<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\Mcp\Tools\CreateAgentTool;

#[ToolTest(CreateAgentTool::class)]
final class CreateAgentToolTest extends EngineTestCase
{
    public function test_an_actor_becomes_an_agent(): void
    {
        $participant = $this->domain(ActorsApi::class)->create();

        JournalServer::tool(CreateAgentTool::class, [
            'participant' => $participant->id,
            'name' => 'Ada',
            'account' => $this->accountId(),
            'driver' => StreamJsonDriver::key(),
            'model' => 'haiku',
            'effort' => 'low',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['actor_id' => $participant->id, 'name' => 'Ada']);
    }
}
