<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartNextTaskCommand::class)]
final class StartNextTaskTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_most_urgent_open_task_of_the_agent_starts_and_no_other(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $agent = $this->agentActor();
        $later = $this->newTask('Fix the plug', $agent->id, 20);
        $first = $this->newTask('Fix the socket', $agent->id, 40);

        $this->dispatch(new StartNextTaskCommand($agent->actorId()));

        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($first)->status);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($later)->status);
    }

    public function test_an_agent_without_an_open_task_starts_none(): void
    {
        $this->actor();

        $next = $this->dispatch(new StartNextTaskCommand($this->agentActor()->actorId()));

        $this->assertTrue($next->isEmpty());
    }

    /**
     * The id of a new task for the holder with this priority.
     */
    private function newTask(string $title, string $holder, int $priority): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder, priority: $priority);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
