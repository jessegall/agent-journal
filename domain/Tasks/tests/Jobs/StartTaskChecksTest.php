<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Jobs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Jobs\RunTaskChecks;
use Domain\Tasks\Jobs\StartTaskChecks;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(AutomationDomain::class)]
#[TestSubject(StartTaskChecks::class)]
final class StartTaskChecksTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_the_line_for_long_work_stays_quiet_while_no_task_waits_on_a_check(): void
    {
        $this->holdHandOuts();
        $this->taskFor($this->actor());

        Bus::fake([RunTaskChecks::class]);

        $this->app->call([new StartTaskChecks(), 'handle']);

        Bus::assertNotDispatched(RunTaskChecks::class);
    }

    #[WritesRecords('a check wait in a place nothing can run it, which the command itself refuses to make')]
    public function test_a_task_that_waits_on_a_check_queues_one_round(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $taskId = $this->taskFor($user)->id;

        $this->dispatch(new BlockTaskCommand($taskId, BlockTaskData::new('Needs the build.')));

        Task::query()->findOrFail($taskId)->waitFor($user, TaskWaitTypes::CHECK, $taskId, new Some('test -f done'));

        Bus::fake([RunTaskChecks::class]);

        $this->app->call([new StartTaskChecks(), 'handle']);

        Bus::assertDispatchedTimes(RunTaskChecks::class, 1);
    }
}
