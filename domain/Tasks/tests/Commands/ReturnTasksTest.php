<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReturnTasksCommand::class)]
final class ReturnTasksTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_the_open_tasks_go_to_the_parent_and_a_finished_one_stays(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $open = $this->newTask('Fix the socket', $child->id);
        $done = $this->newTask('Fix the plug', $child->id);

        $this->dispatch(new UpdateTaskCommand($done, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        $this->dispatch(new ReturnTasksCommand($child->actorId, $parent->actorId));

        $this->assertTrue(Task::query()->findOrFail($open)->isHeldBy($parent));
        $this->assertTrue(Task::query()->findOrFail($done)->isHeldBy($child));
    }

    public function test_all_tasks_that_come_back_are_one_piece_of_news(): void
    {
        Queue::fake([StartWithNotice::class]);

        $jobs = Bus::fake([NotifyTaskChange::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        foreach (range(1, 3) as $number) {
            $this->newTask("Fix socket {$number}", $child->id);
        }

        $this->dispatch(new ReturnTasksCommand($child->actorId, $parent->actorId));

        $reports = $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::WorkOver);

        $this->assertCount(1, $reports);
        $this->assertCount(2, $reports->sole()->withTaskIds);
    }

    public function test_nothing_moves_to_a_parent_that_is_gone(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        $child = $this->agentActor();
        $taskId = $this->newTask('Fix the socket', $child->id);

        $this->dispatch(new ReturnTasksCommand($child->actorId(), '01JABCDEFGHJKMNPQRSTVWXYZ0'));

        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($child));
    }

    /**
     * The id of a new task of who acts now, for the holder.
     */
    private function newTask(string $title, string $holder): string
    {
        $data = CreateTaskData::new(title: $title, holder: $holder);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
