<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\RefreshTaskDependency\RefreshTaskDependencyCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A wait to start a task is read again on each change: each review counts up and keeps it open while the task is
 * unstarted, and a started task ends it.
 */
#[TestsCommand(RefreshTaskDependencyCommand::class)]
final class RefreshTaskDependencyTest extends TestCase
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

        $this->journal->owner()->agent('Ada')->agent('Grace');
        $this->tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');

        $this->journal->actAs('Ada')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id)),
        );
    }

    public function test_each_review_counts_up_and_the_wait_stays_open_while_the_task_is_unstarted(): void
    {
        $before = $this->tasks->startWaitOf('Ship')->version;

        $this->journal->actAs('Ada')->run(new RefreshTaskDependencyCommand($this->tasks->startWaitOf('Ship')->task_id, $this->tasks->startWaitOf('Ship')->id));
        $this->tasks->startRun('Design', 'Grace');
        $this->journal->actAs('Grace')->run(new FinishTaskCommand($this->tasks->taskCalled('Design')->id, 1, 'Done.'));
        $this->journal->actAs('Ada')->run(new RefreshTaskDependencyCommand($this->tasks->startWaitOf('Ship')->task_id, $this->tasks->startWaitOf('Ship')->id));

        $this->assertGreaterThanOrEqual($before + 2, $this->tasks->startWaitOf('Ship')->version);
        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertStartWaitEnd()->assertRunCount(0));
    }

    public function test_a_started_task_ends_the_wait(): void
    {
        $this->tasks->startRun('Design', 'Grace');
        $this->journal->actAs('Grace')->run(new FinishTaskCommand($this->tasks->taskCalled('Design')->id, 1, 'Done.'));
        $this->journal->actAs('Ada')->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id));

        $this->journal->actAs('Ada')->run(new RefreshTaskDependencyCommand($this->tasks->startWaitOf('Ship')->task_id, $this->tasks->startWaitOf('Ship')->id));

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task
            ->assertStartWaitEnd(TaskStartWaitEnd::Started)
            ->assertOpenStartWaits(0));
    }
}
