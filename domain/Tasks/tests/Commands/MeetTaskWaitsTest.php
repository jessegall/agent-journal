<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\OpenTaskAtTime;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MeetTaskWaitsCommand::class)]
final class MeetTaskWaitsTest extends EngineTestCase
{
    use SeedsTasks;

    public function test_a_wait_for_a_time_is_planned_for_it_and_opens_the_task_then(): void
    {
        Queue::fake([OpenTaskAtTime::class, HandOutTasks::class, StartWithNotice::class]);
        $task = $this->task();
        $until = now()->addHour()->toIso8601String();
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Later.', until: $until)));

        $job = Queue::pushed(OpenTaskAtTime::class)->sole();
        $this->travel(61)->minutes();
        $this->app->call([$job, 'handle']);

        $this->assertNotNull($job->delay);
        $this->assertSame(TaskStatus::Open, Task::query()->findOrFail($task->id)->status);
        Queue::assertPushed(HandOutTasks::class);
    }

    public function test_a_wait_that_is_taken_away_leaves_the_task_to_need_a_user(): void
    {
        Queue::fake([HandOutTasks::class, StartWithNotice::class]);
        $task = $this->task();
        $other = $this->task();
        $this->dispatch(new BlockTaskCommand($task->id, BlockTaskData::new('Later.', ["task:{$other->id}"])));
        $wait = Task::query()->findOrFail($task->id)->waits()->sole();

        $this->dispatch(new RemoveTaskWaitCommand($task->id, $wait->id));
        $this->dispatch(new MeetTaskWaitsCommand(TaskWaitTypes::TIME, 'gone', 'nothing'));

        $blocked = Task::query()->findOrFail($task->id);
        $this->assertSame(TaskStatus::Blocked, $blocked->status);
        $this->assertSame([__('tasks.holder.needed')], array_column($blocked->waitLines(), 'text'));
    }
}
