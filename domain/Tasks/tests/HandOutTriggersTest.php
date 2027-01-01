<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests;

use Closure;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\ChooseTaskStart\ChooseTaskStartCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStart;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Every change that can leave a task ready for an agent queues a hand-out.
 */
#[WalkerTest]
final class HandOutTriggersTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsTasks;

    public function test_a_task_made_given_opened_or_set_to_start_queues_a_hand_out(): void
    {
        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $task = $this->task();

        $this->assertHandsOut(fn () => $this->task());

        $agentId = $this->agentActor()->actorId();

        $this->assertHandsOut(fn () => $this->dispatch(new AssignTaskCommand($task->id, AssignTaskData::new($agentId))));
        $this->assertHandsOut(fn () => $this->dispatch(new ChooseTaskStartCommand([$task->id], TaskStart::ByChoice)));

        $this->assertHandsOut(fn () => $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Open)),
        ));
    }

    public function test_changing_the_priority_or_complexity_of_a_free_task_queues_a_hand_out(): void
    {
        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $task = $this->task();
        $this->dispatch(new AssignTaskCommand($task->id, AssignTaskData::new('anyone')));

        $this->assertHandsOut(fn () => $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::new(complexity: 1)),
        ));
        $this->assertHandsOut(fn () => $this->dispatch(
            new UpdateTaskCommand($task->id, UpdateTaskData::new(priority: 30)),
        ));
    }

    public function test_a_change_to_an_assigned_task_does_not_queue_a_hand_out(): void
    {
        Queue::fake([HandOutTasks::class, StartWithNotice::class]);

        $task = $this->task();
        $before = Queue::pushed(HandOutTasks::class)->count();

        $this->dispatch(new UpdateTaskCommand($task->id, UpdateTaskData::new(complexity: 1)));

        $this->assertCount($before, Queue::pushed(HandOutTasks::class));
    }

    /**
     * Asserts that the change queues one hand-out more.
     */
    private function assertHandsOut(Closure $change): void
    {
        $before = Queue::pushed(HandOutTasks::class)->count();

        $change();

        $this->assertGreaterThan($before, Queue::pushed(HandOutTasks::class)->count());
    }
}
