<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskReceivers;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;
use Tests\Support\HookDatabase;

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

    #[WritesRecords('more open tasks than commands make in one test')]
    public function test_an_agent_selects_from_more_than_500_unassigned_tasks(): void
    {
        Queue::fake([StartWithNotice::class, HandOutTasks::class]);
        $this->actor();
        $agent = $this->agentActor();
        $data = CreateTaskData::new(title: 'Task', holder: TaskReceivers::ANYONE, project: 'none', complexity: 1);
        $templateId = $this->dispatch(new CreateTaskCommand($data))->id;
        $template = (array) DB::table('tasks')->where('id', $templateId)->first();
        $rows = [];

        foreach (range(1, 500) as $offset) {
            $id = (string) Str::ulid();
            $rows[] = array_replace($template, [
                'id' => $id,
                'number' => $template['number'] + $offset,
                'priority' => $offset === 500 ? 40 : 20,
            ]);
        }

        DB::table('tasks')->insert($rows);
        $this->dispatch(new StartNextTaskCommand($agent->actorId()));

        $this->assertSame(TaskStatus::Started, Task::query()->findOrFail($id)->status);
    }

    public function test_of_two_agents_that_take_one_task_at_the_same_instant_one_gets_it(): void
    {
        Queue::fake([StartWithNotice::class, HandOutTasks::class]);
        $this->actor();
        $first = $this->agentActor();
        $second = $this->agentActor();
        $data = CreateTaskData::new(title: 'Fix the lamp', holder: TaskReceivers::ANYONE, project: 'none', complexity: 1);
        $taskId = $this->dispatch(new CreateTaskCommand($data))->id;

        $this->takeBesideAnother($first, $second, $taskId);
    }

    /**
     * Has the second agent take the task while the first is taking it, outside the transaction of the test, and then
     * has the database made again.
     */
    #[WritesRecords('the other agent takes the task on a connection of its own, as two workers do')]
    private function takeBesideAnother(Actor $first, Actor $second, string $taskId): void
    {
        HookDatabase::invalidateMigrationDigest(DB::connection());
        DB::commit();

        try {
            $other = DB::connectUsing('other_worker', DB::connection()->getConfig());
            $tries = 0;

            Task::updating(static function () use (&$tries, $other, $second, $taskId): void {
                if (++$tries === 1) {
                    $other->table('tasks')->where('id', $taskId)->update([
                        'holder_actor_id' => $second->actorId(),
                        'holding' => TaskHolding::Held->value,
                        'status' => TaskStatus::Started->value,
                    ]);
                }
            });

            $next = $this->dispatch(new StartNextTaskCommand($first->actorId()));

            $this->assertTrue($next->isEmpty());
            $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($second));
            $other->disconnect();
        } finally {
            Task::flushEventListeners();
            RefreshDatabaseState::$migrated = false;
            DB::beginTransaction();
        }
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
