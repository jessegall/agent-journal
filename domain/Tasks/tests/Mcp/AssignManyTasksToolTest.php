<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\AssignManyTasksTool;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resources\TaskResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignManyTasksTool::class)]
final class AssignManyTasksToolTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_named_agent_gets_every_task_and_the_answer_leaves_out_their_briefs(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $first = $this->freeTask('Fix the socket');
        $second = $this->freeTask('Close the page');

        JournalServer::tool(AssignManyTasksTool::class, [
            'tasks' => [$first->id, "task:{$second->id}"],
            'holder' => $agent->id,
        ])->assertHasNoErrors()->assertSee([$first->title, $second->title])->assertDontSee('Prove it with two pages.');

        $this->assertSame(2, Task::query()->heldBy($agent->actorId())->count());
    }

    /**
     * An open task nobody has.
     */
    private function freeTask(string $title): TaskResource
    {
        $data = CreateTaskData::new(title: $title, brief: 'Prove it with two pages.', holder: 'anyone');

        return $this->dispatch(new CreateTaskCommand($data));
    }
}
