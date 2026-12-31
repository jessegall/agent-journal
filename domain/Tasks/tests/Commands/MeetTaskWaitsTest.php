<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Domains\QueryLimit;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\MeetTaskWaits\MeetTaskWaitsCommand;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\OpenTaskAtTime;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Domain\Tasks\Tests\Support\SeedsTasks;
use Domain\Tasks\Tests\Support\SeedsWaitingTasks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MeetTaskWaitsCommand::class)]
final class MeetTaskWaitsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsTasks;
    use SeedsWaitingTasks;

    #[WritesRecords('dependants nobody has, which costs the least for each of so many')]
    public function test_more_dependants_than_one_query_reads_each_have_their_wait_met(): void
    {
        Queue::fake([HandOutTasks::class, NotifyTaskChange::class, StartWithNotice::class]);

        $count = QueryLimit::RECORD_LIMIT + 1;
        $first = (string) Str::ulid();
        $waits = array_map(static fn (): array => [
            ['type' => 'task', 'subject' => $first, 'inbox' => null],
            ['type' => 'task', 'subject' => (string) Str::ulid(), 'inbox' => null],
        ], range(1, $count));
        $ids = $this->blockedTasks($this->actor(), $count, $waits);

        DB::table('tasks')->update(['holder_actor_id' => null, 'holding' => TaskHolding::Anyone->value]);

        $this->dispatch(new MeetTaskWaitsCommand('task', [$first], 'Done.'));

        $met = TaskWait::queryUnder(Task::query())->where('is_met', true)->textsOf('task_id');

        $this->assertEqualsCanonicalizing($ids, $met);
    }

    #[WritesRecords('how tasks that wait for several things open')]
    #[TestWith([OpensWhen::Any, TaskStatus::Open, 0], 'any wait is enough')]
    #[TestWith([OpensWhen::All, TaskStatus::Blocked, 459], 'every wait is needed')]
    public function test_tasks_with_ten_waits_each_are_read_in_parts(
        OpensWhen $opensWhen,
        TaskStatus $status,
        int $waitsLeft,
    ): void {
        Queue::fake([HandOutTasks::class, NotifyTaskChange::class, StartWithNotice::class]);

        $first = (string) Str::ulid();
        $waits = array_map(static fn (): array => array_map(
            static fn (int $wait): array => [
                'type' => 'task',
                'subject' => $wait === 0 ? $first : (string) Str::ulid(),
                'inbox' => null,
            ],
            range(0, 9),
        ), range(0, 50));
        $ids = $this->blockedTasks($this->actor(), 51, $waits);

        DB::table('tasks')->whereIn('id', $ids)->update(['opens_when' => $opensWhen->value]);

        $queries = $this->queriesOn('task_waits', fn (): mixed => $this->dispatch(
            new MeetTaskWaitsCommand('task', [$first], 'Done.'),
        ));

        $reads = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select'));

        $this->assertCount(3, $reads);
        $this->assertSame(51, Task::query()->whereKey($ids)->where('status', $status)->count());
        $this->assertSame($waitsLeft, TaskWait::queryUnder(Task::query())->where('is_met', false)->count());
    }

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
        $this->dispatch(new MeetTaskWaitsCommand(TaskWaitTypes::TIME, ['gone'], 'nothing'));

        $blocked = Task::query()->findOrFail($task->id);

        $this->assertSame(TaskStatus::Blocked, $blocked->status);
        $this->assertTrue($blocked->needsUser());
        $this->assertSame([], $blocked->waitLines());
    }
}
