<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\States;

use App\Actors\ActorReference;
use App\States\AgentState;
use App\States\Contracts\StateBuilder;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Events\StartWaitReviewed;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Support\States\StartPayloads\TaskStartWaitStart;
use Domain\Tasks\Support\States\WaitForTaskStartState;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;

/**
 * An agent's refused start waits on its own wait's reviews: a review of another wait or an older review changes
 * nothing, and a newer review that ends the wait finishes it.
 */
#[TestsState(WaitForTaskStartState::class)]
final class WaitForTaskStartStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The refused start rolls back for real, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'tasks',
        'task_runs',
        'task_start_waits',
        'assignments',
        'agent_stacks',
        'shell_receipts',
        'users',
        'agents',
        'agent_sessions',
        'number_groups',
        'inboxes',
        'inbox_members',
        'task_history',
        'task_dependencies',
        'task_dependency_history',
        'session_tokens',
        'hook_calls',
        'links',
        'settings_records',
    ];

    private TaskFixtureBuilder $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Ada');
        $this->tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');

        $this->journal->actAs('Ada')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id)),
        );
    }

    public function test_only_a_newer_review_of_its_wait_moves_it(): void
    {
        $wait = $this->tasks->startWaitOf('Ship');
        $ada = ActorReference::fromStored($wait->actor_type, $wait->actor_id);

        $this->journal->stateOn('Ada', $this->waiting(), fn (StateHandle $state) => $state
            ->event(
                new StartWaitReviewed('another-wait', $wait->task_id, $ada, 99, [], true),
                fn (StateAssert $verification) => $verification->isLive(),
            )
            ->event(
                new StartWaitReviewed($wait->id, $wait->task_id, $ada, 0, [], true),
                fn (StateAssert $verification) => $verification->isLive(),
            )
            ->event(
                new StartWaitReviewed($wait->id, $wait->task_id, $ada, 99, [], true),
                fn (StateAssert $verification) => $verification->isFinished(),
            ));
    }

    private function waiting(): AgentState
    {
        $wait = $this->tasks->startWaitOf('Ship');
        $task = $this->tasks->taskCalled('Ship');

        return $this->app->make(StateBuilder::class)->make(
            new TaskStartWaitStart($wait->id, $task->id, $task->number, [$this->tasks->taskCalled('Design')->id]),
        );
    }
}
