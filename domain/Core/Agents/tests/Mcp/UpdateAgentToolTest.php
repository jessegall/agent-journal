<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Models\Agent;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateAgentTool::class)]
final class UpdateAgentToolTest extends EngineTestCase
{
    public function test_the_name_changes(): void
    {
        $actor = $this->actor();

        $agent = $this->dispatch(
            new CreateAgentCommand(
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

    public function test_someone_other_than_the_owner_cannot_change_the_agent(): void
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
        Agent::query()->whereKey($agent->id)->update(['owner_actor_id' => $this->newActor()->actorId()]);

        JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'name' => 'Grace',
        ])->assertHasErrors();

        $this->assertDatabaseMissing('agents', ['name' => 'Grace']);
    }

    public function test_the_owner_changes_the_agent(): void
    {
        $agent = $this->dispatch(
            new CreateAgentCommand(
                $this->accountId(),
                CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );
        Agent::query()->whereKey($agent->id)->update(['owner_actor_id' => $this->actor()->actorId()]);

        JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'name' => 'Grace',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Grace']);
    }
}
