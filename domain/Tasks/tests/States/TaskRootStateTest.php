<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\States\Contracts\StateBuilder;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;
use Domain\Tasks\Support\States\TaskRootState;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * A kept wait to start a task goes on its agent's stack with the prerequisites it waits on.
 */
#[TestsState(TaskRootState::class)]
final class TaskRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['tasks', 'task_start_waits', 'agent_stacks', 'shell_receipts', 'number_groups'];

    public function test_the_wait_is_on_the_agents_stack(): void
    {
        $this->journal->owner()->agent('Ada');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');
        $ship = $tasks->taskCalled('Ship');
        $this->journal->actAs('Ada')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($ship->id)),
        );
        $wait = $tasks->startWaitOf('Ship');
        $unmet = [$tasks->taskCalled('Design')->id];

        $waiting = $this->app->make(StateBuilder::class)->make(
            new TaskStartWaitStart($wait->id, $ship->id, $ship->number, $unmet),
        );
        $this->journal->stateOn('Ada', $waiting, fn (StateHandle $state) => $state);
    }
}
