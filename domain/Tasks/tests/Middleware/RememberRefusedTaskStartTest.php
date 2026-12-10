<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Middleware;

use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Middleware\RememberRefusedTaskStart;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;

/**
 * An agent's start refused on unfinished prerequisites keeps its wait once the refused start rolled back, and the
 * refusal still reaches the agent; a user's refusal keeps nothing, and a newer refusal replaces the older wait.
 */
#[TestsMiddleware(RememberRefusedTaskStart::class)]
final class RememberRefusedTaskStartTest extends TestCase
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
    }

    public function test_an_agents_refused_start_keeps_its_wait_after_the_rollback_and_starts_nothing(): void
    {
        $this->refuseStartAs('Ada');

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task
            ->assertOpenStartWaits(1)
            ->assertStartWaitEnd(null)
            ->assertRunCount(0));
    }

    public function test_a_users_refused_start_keeps_no_wait(): void
    {
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->assertThrows(
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id)),
            TaskDependenciesUnmet::class,
        );

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(0));
    }

    public function test_a_newer_refused_start_replaces_the_older_wait(): void
    {
        $this->refuseStartAs('Ada');
        $older = $this->tasks->startWaitOf('Ship');

        $this->refuseStartAs('Ada');

        $this->assertSame(TaskStartWaitEnd::Superseded, $older->refresh()->end_reason);
        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(1)->assertStartWaitEnd(null));
    }

    private function refuseStartAs(string $agent): void
    {
        $this->journal->actAs($agent)->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id)),
        );
    }
}
