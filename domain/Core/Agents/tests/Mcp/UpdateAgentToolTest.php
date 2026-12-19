<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;

#[ToolTest(UpdateAgentTool::class)]
final class UpdateAgentToolTest extends EngineTestCase
{
    public function test_the_name_changes(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->domain(AgentsApi::class)->create(
            $participant,
            $this->accountId(),
            name: 'Ada',
            driver: StreamJsonDriver::class,
            model: 'haiku',
            effort: 'low',
        );

        JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'name' => 'Grace',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'name' => 'Grace',
        ]);
    }
}
