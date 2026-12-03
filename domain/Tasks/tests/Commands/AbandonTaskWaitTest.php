<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Records\Exceptions\RecordUnavailable;
use Domain\Tasks\Commands\AbandonTaskWait\AbandonTaskWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Exceptions\TaskWaitsUnmet;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * An agent drops its own wait to start a task; another agent cannot reach it.
 */
#[TestsCommand(AbandonTaskWaitCommand::class)]
final class AbandonTaskWaitTest extends TestCase
{
    use CommitsHookRows;

    /**
     * The refused start rolls back for real, so these tests commit and empty what they wrote.
     */
    private const array TABLES = [
        'tasks',
        'task_runs',
        'task_start_waits',
        'claim_authorizations',
        'assignments',
        'agent_stacks',
        'command_receipts',
        'users',
        'agents',
        'agent_sessions',
        'number_groups',
        'inboxes',
        'inbox_members',
        'task_history',
        'task_waits',
        'task_wait_history',
        'session_tokens',
        'hook_calls',
        'links',
        'settings_records',
    ];

    private TaskFixtures $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Ada')->agent('Grace');
        $this->tasks = $this->journal->fixtures(TaskFixtures::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');

        $this->journal->actAs('Ada')->assertRefused(
            TaskWaitsUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id)),
        );
    }

    public function test_its_agent_drops_the_wait_and_dropping_it_again_keeps_the_first_reason(): void
    {
        $this->journal->actAs('Ada')->run(new AbandonTaskWaitCommand($this->tasks->startWaitOf('Ship')->id));
        $this->journal->actAs('Ada')->run(new AbandonTaskWaitCommand($this->tasks->startWaitOf('Ship')->id));

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task
            ->assertStartWaitEnd(TaskStartWaitEnd::Abandoned)
            ->assertOpenStartWaits(0));
    }

    public function test_another_agent_cannot_drop_the_wait(): void
    {
        $this->journal->actAs('Grace')->assertRefused(
            RecordUnavailable::class,
            fn () => $this->journal->run(new AbandonTaskWaitCommand($this->tasks->startWaitOf('Ship')->id)),
        );

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(1));
    }
}
