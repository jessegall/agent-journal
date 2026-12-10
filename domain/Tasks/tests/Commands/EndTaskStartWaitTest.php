<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\EndTaskStartWait\EndTaskStartWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStartWaitEnd;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\Fixtures\TestTask;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A task's wait to start ends with the reason given, and no wait stays open.
 */
#[TestsCommand(EndTaskStartWaitCommand::class)]
final class EndTaskStartWaitTest extends TestCase
{
    use CommitsHookRecords;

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

    public function test_the_wait_ends_with_its_reason(): void
    {
        $this->journal->owner()->agent('Ada');
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');
        $this->journal->actAs('Ada')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($tasks->taskCalled('Ship')->id)),
        );
        $wait = $tasks->startWaitOf('Ship');

        $this->journal->asSystem(new EndTaskStartWaitCommand($wait->task_id, $wait->id, TaskStartWaitEnd::Superseded));

        $tasks->withTask('Ship', fn (TestTask $task) => $task
            ->assertStartWaitEnd(TaskStartWaitEnd::Superseded)
            ->assertOpenStartWaits(0));
    }
}
