<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\States\Contracts\StateBuilder;
use Domain\Tasks\Commands\ActivateTaskWork\ActivateTaskWorkCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;

/**
 * A started task's run becomes the calling agent's active work, and activating it again keeps it so.
 */
#[TestsCommand(ActivateTaskWorkCommand::class)]
final class ActivateTaskWorkTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'tasks',
        'task_runs',
        'claim_authorizations',
        'assignments',
        'agent_stacks',
        'shell_receipts',
        'number_groups',
    ];

    public function test_the_run_is_the_agents_active_work(): void
    {
        $this->journal->owner()->agent('Worker');
        $task = $this->journal->fixtures(TaskFixtures::class)->createTask('Ship');
        $this->journal->actAs('Worker')->run(new StartTaskCommand($task->id));

        $this->journal->actAs('Worker')->run(new ActivateTaskWorkCommand($task->id));

        $work = new TaskWorkStart($this->app->make(TaskFinder::class)->get($task->id));
        $working = $this->app->make(StateBuilder::class)->make($work);
        $this->journal->stateOn('Worker', $working, fn (StateHandle $state) => $state);
    }
}
