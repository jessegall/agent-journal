<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\AssignTaskTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignTaskTool::class)]
final class AssignTaskToolTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string BRIEF = 'The socket drops each time a page is closed, so nothing that is sent later comes in. '
        .'Find out who closes it, keep it open for as long as one page listens, and prove that with two pages that are '
        .'opened and closed after each other. Leave the retries as they are, as the client counts them itself, and '
        .'write down what the server did before.';

    public function test_the_named_agent_gets_the_task(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: self::BRIEF)));

        JournalServer::tool(AssignTaskTool::class, [
            'task' => $task->id,
            'holder' => $agent->id,
        ])->assertHasNoErrors()->assertSee((string) $task->number)->assertDontSee(self::BRIEF);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'holder_actor_id' => $agent->actorId(),
        ]);
    }
}
