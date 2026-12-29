<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Accounts\Commands\ShareAccount\ShareAccountCommand;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Mcp\Tools\UpdateAgentTool;
use Domain\Core\Agents\Resources\AgentResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateAgentTool::class)]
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

    public function test_new_tasks_are_switched_off_and_not_by_someone_else(): void
    {
        $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $accountId = $this->accountId();
        $agent = $this->dispatch(new CreateAgentCommand($accountId, $data));

        JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'takesNewTasks' => false,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'takes_new_tasks' => false,
        ]);

        $this->asActor($this->newActor(), fn () => JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'takesNewTasks' => true,
        ])->assertHasErrors());

        $this->assertDatabaseHas('agents', [
            'id' => $agent->id,
            'takes_new_tasks' => false,
        ]);
    }

    public function test_someone_other_than_the_owner_cannot_change_the_agent(): void
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $accountId = $this->accountId();
        $making = new CreateAgentCommand($accountId, $data);

        $this->dispatch(new ShareAccountCommand($accountId, true));

        $agent = $this->asActor($this->newActor(), fn (): AgentResource => $this->dispatch($making));

        JournalServer::tool(UpdateAgentTool::class, [
            'agent' => $agent->id,
            'name' => 'Grace',
        ])->assertHasErrors();

        $this->assertDatabaseMissing('agents', ['name' => 'Grace']);
    }
}
