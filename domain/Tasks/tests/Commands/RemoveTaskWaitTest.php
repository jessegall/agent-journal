<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\AddTaskWait\AddTaskWaitCommand;
use Domain\Tasks\Commands\CancelTask\CancelTaskCommand;
use Domain\Tasks\Commands\RemoveTaskWait\RemoveTaskWaitCommand;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Enums\TaskWaitChange;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWaitHistory;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * A wait whose prerequisite was cancelled still holds its task until it is removed; the removal frees the task and
 * the history keeps every change.
 */
#[TestsCommand(RemoveTaskWaitCommand::class)]
final class RemoveTaskWaitTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'task_history',
        'task_waits',
        'task_wait_history',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'claim_authorizations',
        'command_receipts',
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
        $this->runCommand(new AddTaskWaitCommand($this->second->id, $this->first->id));
        $this->runCommand(new CancelTaskCommand($this->first->id, 'Not needed.'));

        $this->assertSame([], $this->waits()->readyAmong([$this->second->id]));
        $waits = $this->waits()->waitsOf($this->second->id);
        $this->assertFalse($waits->waitsFor[0]->isSatisfied);
        $this->assertSame($this->second->id, $this->waits()->waitsOf($this->first->id)->holdsUp[0]->taskId);

        $this->runCommand(new RemoveTaskWaitCommand($this->second->id, $this->first->id));

        $taskWaitHistory = TaskWaitHistory::query()->orderBy('created_at')->orderBy('id')->pluck('change');

        $this->assertSame(
            [TaskWaitChange::Added, TaskWaitChange::Removed],
            $taskWaitHistory->all(),
        );

        $this->assertSame([$this->second->id], $this->waits()->readyAmong([$this->second->id]));
    }

    private function waits(): TaskWaitRepository
    {
        return $this->app->make(TaskWaitRepository::class);
    }

    private function runCommand(object $command): void
    {
        $this->journal->run($command);
    }

    private function tasks(): TaskFixtures
    {
        return $this->journal->fixtures(TaskFixtures::class);
    }
}
