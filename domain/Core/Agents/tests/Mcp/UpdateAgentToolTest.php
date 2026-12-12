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
        $participant = $actors->findOrFail($actors->create()->id);
        $agent = $this->domain(AgentsStore::class)->create($participant, $this->accountId(), new CreateAgentData('Ada', driver: 'claude.stream-json', model: 'haiku', effort: 'low'));

        JournalServer::tool(UpdateAgentTool::class, ['agent' => $agent->id, 'name' => 'Grace'])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Grace']);
    }
}
