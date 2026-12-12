<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\DeleteAgentTool;

#[Tests(DeleteAgentTool::class)]
final class DeleteAgentToolTest extends EngineTestCase
{
    public function test_the_agent_goes(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->domain(AgentsStore::class)->create($participant, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        JournalServer::tool(DeleteAgentTool::class, ['agent' => $agent->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
    }
}
