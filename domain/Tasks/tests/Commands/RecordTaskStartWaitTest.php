<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\RecordTaskStartWait\RecordTaskStartWaitCommand;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * An agent's wait to start a task is kept only while the task, read again under the lock, is unstarted and waits.
 */
#[TestsCommand(RecordTaskStartWaitCommand::class)]
final class RecordTaskStartWaitTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The wait's stack push commits for real, so these tests commit and empty what they wrote.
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
    }

    public function test_a_task_that_still_waits_keeps_the_agents_wait(): void
    {
        $this->journal->actAs('Ada')->run(new RecordTaskStartWaitCommand($this->tasks->taskCalled('Ship')->id));

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(1)->assertRunCount(0));
    }

    public function test_a_task_that_waits_on_nothing_now_keeps_no_wait(): void
    {
        $this->tasks->startRun('Design', 'Grace');
        $this->journal->actAs('Grace')->run(new FinishTaskCommand($this->tasks->taskCalled('Design')->id, 1, 'Done.'));

        $this->journal->actAs('Ada')->run(new RecordTaskStartWaitCommand($this->tasks->taskCalled('Ship')->id));

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(0));
    }
}
