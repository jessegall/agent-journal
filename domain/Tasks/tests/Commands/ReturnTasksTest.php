<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\ReturnTasks\ReturnTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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
        $taskId = $this->newTask('Fix the plug', $child->id);

        $this->dispatch(new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));
        $this->dispatch(new ReturnTasksCommand($child->actorId, $parent->actorId));

        $this->assertTrue(Task::query()->findOrFail($open)->isHeldBy($parent));
        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($child));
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

    public function test_a_child_with_more_tasks_than_one_query_gives_hands_over_each_of_them(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));
        $this->fillWithTasks($child, QueryLimit::RECORD_LIMIT + 1);

        // The states follow two events of each task, which is not what is proven here.
        $this->recordEvents();

        $this->dispatch(new ReturnTasksCommand($child->actorId, $parent->actorId));

        $this->assertSame(0, Task::query()->heldBy($child->actorId)->count());
        $this->assertSame(QueryLimit::RECORD_LIMIT + 1, Task::query()->heldBy($parent->actorId)->count());
    }

    public function test_giving_back_tasks_stores_no_message_for_each_but_their_own_events(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();

        [$parent, $child] = $this->assignedFamily();

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $this->fillWithTasks($child, 30);

        $stored = 0;

        DB::listen(static function (QueryExecuted $query) use (&$stored): void {
            if (str_starts_with($query->sql, 'insert into "bus_outbox"')) {
                $stored += intdiv(count($query->bindings), 3);
            }
        });

        $withdrawn = [];

        Event::listen(AgentNoticeWithdrawn::class, static function (AgentNoticeWithdrawn $notice) use (&$withdrawn): void {
            $withdrawn[$notice->actorId] = count($notice->sources);
        });

        $this->dispatch(new ReturnTasksCommand($child->actorId, $parent->actorId));

        $this->assertSame([$child->actorId => 30], $withdrawn);

        // Each task raises that it changed and that its holder did, which the states follow.
        $this->assertLessThanOrEqual(10, $stored - 2 * 30);
    }

    /**
     * Gives the agent so many open tasks of its own.
     */
    #[WritesRecords('more tasks than a command makes in the time of a test')]
    private function fillWithTasks(AgentResource $holder, int $count): void
    {
        $tasks = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $holder->actorId,
            'number' => 1000 + $number,
            'title' => "Fix socket {$number}",
            'status' => TaskStatus::Open->value,
            'holder_actor_id' => $holder->actorId,
            'holding' => TaskHolding::Held->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('tasks')->insert($tasks);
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
