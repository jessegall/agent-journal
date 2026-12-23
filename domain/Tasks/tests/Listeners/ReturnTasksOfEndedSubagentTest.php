<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Listeners\ReturnTasksOfEndedSubagent;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(ReturnTasksOfEndedSubagent::class)]
final class ReturnTasksOfEndedSubagentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_the_open_tasks_of_a_subagent_in_the_driver_of_another_go_to_its_parent_once_it_ends(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();
        $parent = $this->host();
        $parentActor = $this->app->make(ActorResolver::class)->actorOf($parent->actorId);
        $hostRunId = $this->runOf($parent->actorId, 'claude');
        $child = $this->startedChildOf($parent, $hostRunId);
        $run = $this->observedRunOf($child, $hostRunId);
        $childActor = $this->app->make(ActorResolver::class)->actorOf($child->actorId);
        $task = $this->givenTask($parentActor, $child->id);
        $finished = $this->givenTask($parentActor, $child->id);
        $finish = new UpdateTaskCommand($finished->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));

        $this->asActor($childActor, fn () => $this->dispatch($finish));

        $this->assertTrue($task->fresh()?->isHeldBy($childActor));

        $this->dispatch(new EndDriverRunCommand($run->id));

        $this->assertTrue($task->fresh()->isHeldBy($parentActor));
        $this->assertTrue($finished->fresh()?->isHeldBy($childActor));
    }

    /**
     * A task of the giver, given to the agent of the id.
     */
    private function givenTask(Actor $giver, string $holderId): Task
    {
        $create = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));
        $taskId = $this->asActor($giver, fn (): string => $this->dispatch($create)->id);
        $assign = new AssignTaskCommand($taskId, AssignTaskData::new($holderId));

        $this->asActor($giver, fn () => $this->dispatch($assign));

        return Task::query()->findOrFail($taskId);
    }
}
