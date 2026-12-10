<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\AddTaskDependency\AddTaskDependencyCommand;
use Domain\Tasks\Commands\CancelTask\CancelTaskCommand;
use Domain\Tasks\Commands\RemoveTaskDependency\RemoveTaskDependencyCommand;
use Domain\Tasks\Enums\TaskDependencyChange;
use Domain\Tasks\Http\Support\TaskDependencySource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependencyHistory;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A wait whose prerequisite was cancelled still holds its task until it is removed; the removal frees the task and
 * the history keeps every change.
 */
#[TestsCommand(RemoveTaskDependencyCommand::class)]
final class RemoveTaskDependencyTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'task_history',
        'task_dependencies',
        'task_dependency_history',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'shell_receipts',
        'number_groups',
        'inboxes',
        'inbox_members',
    ];

    private Task $first;

    private Task $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->first = $this->tasks()->createTask('Prepare records');
        $this->second = $this->tasks()->createTask('Publish records');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);
    }

    public function test_a_cancelled_prerequisite_leaves_the_wait_outstanding_and_history_keeps_every_change(): void
    {
        $this->runCommand(new AddTaskDependencyCommand($this->second->id, $this->first->id));
        $this->runCommand(new CancelTaskCommand($this->first->id, 'Not needed.'));

        $this->assertSame([$this->first->id], $this->waits()->waitsOf($this->second->id)->unmetTaskIds());
        $waits = $this->waits()->waitsOf($this->second->id);
        $this->assertFalse($waits->waitsFor[0]->isSatisfied);
        $this->assertSame($this->second->id, $this->waits()->waitsOf($this->first->id)->holdsUp[0]->taskId);

        $this->runCommand(new RemoveTaskDependencyCommand($this->second->id, $this->first->id));

        $taskDependencyHistory = TaskDependencyHistory::query()->orderBy('created_at')->orderBy('id')->pluck('change');

        $this->assertSame(
            [TaskDependencyChange::Added, TaskDependencyChange::Removed],
            $taskDependencyHistory->all(),
        );

        $this->assertSame([], $this->waits()->waitsOf($this->second->id)->unmetTaskIds());
    }

    private function waits(): TaskDependencySource
    {
        return $this->app->make(TaskDependencySource::class);
    }

    private function runCommand(object $command): void
    {
        $this->journal->run($command);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
