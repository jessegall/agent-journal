<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\AddTaskDependency\AddTaskDependencyCommand;
use Domain\Tasks\Exceptions\TaskDependencyRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A task is made to wait on another; a wait that would close a cycle and a task waiting on itself are refused and
 * add nothing.
 */
#[TestsCommand(AddTaskDependencyCommand::class)]
final class AddTaskDependencyTest extends TestCase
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

    public function test_a_cycle_and_a_self_link_are_refused(): void
    {
        $this->runCommand(new AddTaskDependencyCommand($this->second->id, $this->first->id));

        $this->assertThrows(
            fn () => $this->runCommand(new AddTaskDependencyCommand($this->first->id, $this->second->id)),
            TaskDependencyRefused::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(new AddTaskDependencyCommand($this->first->id, $this->first->id)),
            TaskDependencyRefused::class,
        );

        $taskDependency = TaskDependency::query()->count();
        $this->assertSame(1, $taskDependency);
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
