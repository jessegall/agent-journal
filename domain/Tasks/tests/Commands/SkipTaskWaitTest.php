<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Tasks\Commands\AddTaskWait\AddTaskWaitCommand;
use Domain\Tasks\Commands\SkipTaskWait\SkipTaskWaitCommand;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Resolvers\TaskWaitResolver;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The owner skips a wait with a reason, kept with who and when, and the task is ready; an empty reason is refused.
 */
#[TestsCommand(SkipTaskWaitCommand::class)]
final class SkipTaskWaitTest extends TestCase
{
    use CommitsHookRecords;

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
        $this->runCommand(new AddTaskWaitCommand($this->second->id, $this->first->id));

        $this->assertThrows(
            fn () => $this->runCommand(new SkipTaskWaitCommand($this->second->id, $this->first->id, '')),
        );

        $this->runCommand(new SkipTaskWaitCommand($this->second->id, $this->first->id, $skipReason));

        $wait = TaskWaitResolver::between($this->second->id, $this->first->id)->optional()->resolve()->getOrElse(null);
        $this->assertNotNull($wait?->skipped_at);

        $this->assertSame([
            $this->journal->ownerUser()->id,
            $skipReason,
        ], [
            $wait->skipped_by_id,
            $wait->skip_reason,
        ]);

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

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
