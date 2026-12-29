<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Jobs\RunTaskChecks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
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
