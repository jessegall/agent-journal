<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Mcp\Tools\UpdateAgentTool;

#[Tests(UpdateAgentTool::class)]
final class UpdateAgentToolTest extends EngineTestCase
{
    public function test_the_name_changes(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($actor)->id);
        $agent = $this->domain(AgentsStore::class)->create($actor, $participant, $this->accountId(), new CreateAgentData('Ada'));

        JournalServer::tool(UpdateAgentTool::class, ['agent' => $agent->id, 'name' => 'Grace'])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Grace']);
    }
}
