<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;

#[ToolTest(UpdateAgentTool::class)]
final class UpdateAgentToolTest extends EngineTestCase
{
    public function test_the_name_changes(): void
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->dispatch(
            new CreateAgentCommand(
                $participant->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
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
