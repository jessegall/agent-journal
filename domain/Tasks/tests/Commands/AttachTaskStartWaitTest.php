<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\States\Contracts\StateBuilder;
use Domain\Tasks\Commands\AttachTaskStartWait\AttachTaskStartWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskWaitsUnmet;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * A kept wait to start a task goes on its agent's stack with the prerequisites it waits on.
 */
#[TestsCommand(AttachTaskStartWaitCommand::class)]
final class AttachTaskStartWaitTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['tasks', 'task_start_waits', 'agent_stacks', 'shell_receipts', 'number_groups'];

    public function test_the_wait_is_on_the_agents_stack(): void
    {
        $this->journal->owner()->agent('Ada');
        $tasks = $this->journal->fixtures(TaskFixtures::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');
        $ship = $tasks->taskCalled('Ship');
        $this->journal->actAs('Ada')->assertRefused(
            TaskWaitsUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($ship->id)),
        );
        $wait = $tasks->startWaitOf('Ship');
        $unmet = [$tasks->taskCalled('Design')->id];
        $ada = $this->journal->actorCalled('Ada');

        $this->journal->run(new AttachTaskStartWaitCommand($wait->id, $ship->id, $ship->number, $ada, $unmet));

        $waiting = $this->app->make(StateBuilder::class)->make(
            new TaskStartWaitStart($wait->id, $ship->id, $ship->number, $unmet),
        );
        $this->journal->stateOn('Ada', $waiting, fn (StateHandle $state) => $state);
    }
}
