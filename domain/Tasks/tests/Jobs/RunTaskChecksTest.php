<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Contracts\TaskCheck;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Dto\TaskCheckOutcome;
use Domain\Tasks\Jobs\RunTaskChecks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskChecks;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(AutomationDomain::class)]
#[TestSubject(RunTaskChecks::class)]
final class RunTaskChecksTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_check_that_cannot_run_says_so_on_the_task_and_keeps_it_blocked(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $taskId = $this->blockedOnCheck($user);

        $this->app->call([new RunTaskChecks(), 'handle']);

        $task = Task::query()->findOrFail($taskId);
        $this->assertSame(
            __('tasks.waits.check.problem', ['reason' => __('tasks.refused.no_check_folder')]),
            $task->waitLines()[0]->text,
        );
    }

    public function test_it_runs_on_the_queue_for_long_work(): void
    {
        $this->assertSame('long', new RunTaskChecks()->connection);
    }

    #[WritesRecords('more blocked tasks and check waits than commands make in one test')]
    public function test_a_round_checks_only_ten_of_more_than_500_waits(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $taskId = $this->blockedOnCheck($user);
        $task = (array) DB::table('tasks')->where('id', $taskId)->first();
        $wait = (array) DB::table('task_waits')->where('task_id', $taskId)->first();
        $tasks = [];
        $waits = [];

        foreach (range(1, 500) as $offset) {
            $id = (string) Str::ulid();
            $tasks[] = array_replace($task, ['id' => $id, 'number' => $task['number'] + $offset]);
            $waits[] = array_replace($wait, ['id' => (string) Str::ulid(), 'task_id' => $id, 'subject_id' => $id]);
        }

        DB::table('tasks')->insert($tasks);
        DB::table('task_waits')->insert($waits);
        $otherId = (string) Str::ulid();
        $other = array_replace($wait, ['id' => $otherId, 'type' => TaskWaitTypes::APPROVED_CHECK]);
        DB::table('task_waits')->insert($other);
        $this->travel(1)->minutes();

        $this->app->call([new RunTaskChecks(), 'handle']);

        $this->assertSame(10, DB::table('task_waits')->whereNotNull('problem')->count());
        $this->assertNull(DB::table('task_waits')->where('id', $otherId)->value('problem'));

        $this->travel(1)->minutes();
        $this->app->call([new RunTaskChecks(), 'handle']);

        $this->assertSame(20, DB::table('task_waits')->whereNotNull('problem')->count());
    }

    public function test_two_rounds_that_read_the_same_waits_run_each_check_once(): void
    {
        $this->holdHandOuts();
        $this->blockedOnCheck($this->actor());
        $runs = 0;
        $check = $this->createStub(TaskCheck::class);
        $check->method('run')->willReturnCallback(function () use (&$runs): TaskCheckOutcome {
            $runs++;

            return new TaskCheckOutcome(false);
        });
        $this->app->instance(TaskChecks::class, $check);
        $hasSecondRound = false;
        DB::listen(function (QueryExecuted $query) use (&$hasSecondRound): void {
            if (! $hasSecondRound && str_contains($query->sql, 'order by "updated_at"')) {
                $hasSecondRound = true;
                $this->app->call([new RunTaskChecks(), 'handle']);
            }
        });

        $this->app->call([new RunTaskChecks(), 'handle']);

        $this->assertTrue($hasSecondRound);
        $this->assertSame(1, $runs);
    }

    /**
     * A task blocked on a command, outside every project, that nothing can run.
     */
    #[WritesRecords('a check wait in a place nothing can run it, which the command itself refuses to make')]
    private function blockedOnCheck(Actor $user): string
    {
        $taskId = $this->taskFor($user)->id;
        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('Needs the build.')));

        Task::query()->findOrFail($taskId)->waitFor($user, TaskWaitTypes::CHECK, $taskId, new Some('test -f done'));

        return $taskId;
    }
}
