<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;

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
