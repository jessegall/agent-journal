<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\AddTaskDependency\AddTaskDependencyCommand;
use Domain\Tasks\Commands\SkipTaskDependency\SkipTaskDependencyCommand;
use Domain\Tasks\Http\Support\TaskDependencySource;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * The owner skips a wait with a reason, kept with who and when, and the task is ready; an empty reason is refused.
 */
#[TestsCommand(SkipTaskDependencyCommand::class)]
final class SkipTaskDependencyTest extends TestCase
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

    public function test_a_skip_needs_a_reason_and_keeps_who_and_when(): void
    {
        $skipReason = 'Done by hand.';
        $this->runCommand(new AddTaskDependencyCommand($this->second->id, $this->first->id));

        $this->assertThrows(
            fn () => $this->runCommand(new SkipTaskDependencyCommand($this->second->id, $this->first->id, '')),
        );

        $this->runCommand(new SkipTaskDependencyCommand($this->second->id, $this->first->id, $skipReason));

        $wait = $this->second->waitOn($this->first->id)->getOrElse(null);
        $this->assertNotNull($wait?->skipped_at);

        $this->assertSame([
            $this->journal->ownerUser()->id,
            $skipReason,
        ], [
            $wait->skipped_by_id,
            $wait->skip_reason,
        ]);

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
