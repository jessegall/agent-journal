<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Mcp\Tools\UpdateAgentTool;

#[Tests(UpdateAgentTool::class)]
final class UpdateAgentToolTest extends EngineTestCase
{
    public function test_the_name_changes(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsDomain::class);
        $participant = $actors->findOrFail($actors->create($actor)->id);
        $agent = $this->domain(AgentsDomain::class)->create($actor, $participant, new CreateAgentData('Ada'));

        JournalServer::tool(UpdateAgentTool::class, ['agent' => $agent->id, 'name' => 'Grace'])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Grace']);
    }
}
