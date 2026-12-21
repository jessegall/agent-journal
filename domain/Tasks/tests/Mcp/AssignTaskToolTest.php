<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\AssignTaskTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(AssignTaskTool::class)]
final class AssignTaskToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_named_agent_gets_the_task(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        JournalServer::tool(AssignTaskTool::class, [
            'task' => $task->id,
            'holder' => $agent->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'holder_actor_id' => $agent->actorId(),
        ]);
    }
}
