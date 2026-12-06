<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandInputInvalid;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Dtos\TaskTransition;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRunOfAnotherActor;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;

/**
 * The agent that runs a task blocks it with the reason it waits; a run that is not the current one and a blank or
 * empty reason are refused, and the task still runs.
 */
#[TestsCommand(BlockTaskCommand::class)]
final class BlockTaskTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'tasks',
        'task_runs',
        'users',
        'task_history',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'shell_receipts',
        'number_groups',
        'inboxes',
        'inbox_members',
    ];

    private Task $task;

    private int $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('First');
        $this->task = $this->tasks()->createTask('Owned work', 'Build it.');
        $this->run = $this->journal->actAs('First')->run(new StartTaskCommand($this->task->id))->get();
    }

    public function test_a_blocked_task_keeps_the_reason_it_waits(): void
    {
        $blockReason = 'Waits on review.';
        $this->journal->run(new BlockTaskCommand($this->task->id, $this->run, $blockReason));

        $this->assertSame(
            [TaskStatus::Blocked, $blockReason],
            [$this->task->refresh()->status, $this->task->block_reason],
        );
    }

    public function test_another_run_and_a_blank_or_empty_reason_are_refused_and_the_task_still_runs(): void
    {
        $this->assertThrows(
            fn () => $this->journal->run(new BlockTaskCommand($this->task->id, $this->run + 1, 'Wrong run.')),
            TaskRunOfAnotherActor::class,
        );

        foreach ([
            '   ',
            '',
        ] as $reason) {
            $this->assertThrows(
                fn () => $this->journal->run(new BlockTaskCommand($this->task->id, $this->run, $reason)),
                CommandInputInvalid::class,
                'reason:',
            );
        }

        $this->assertSame(TaskStatus::Started, $this->task->refresh()->status);
    }

    public function test_a_block_of_one_run_keeps_its_reason_after_the_next_run_starts(): void
    {
        $reason = 'Waits for the schema.';

        $task = $this->tasks()->createTask('task');
        $this->journal->actAsUserId($this->journal->ownerUser()->id);

        $this->runCommand(new StartTaskCommand($task->id));
        $this->runCommand(new BlockTaskCommand($task->id, 1, $reason));
        $this->runCommand(new StartTaskCommand($task->id));

        $history = $this->app->make(TaskActivityRepository::class)->historyOf($task->id, null, 10);

        $this->assertSame(
            [
                [2, TaskStatus::Blocked, TaskStatus::Started, null],
                [1, TaskStatus::Started, TaskStatus::Blocked, $reason],
                [1, TaskStatus::Open, TaskStatus::Started, null],
            ],
            array_map(
                fn (TaskTransition $entry) => [
                    $entry->runNumber,
                    $entry->fromStatus,
                    $entry->toStatus,
                    $entry->text,
                ],
                $history->entries,
            ),
        );

        $this->assertSame([3, 2, 1], array_map(fn (TaskTransition $entry) => $entry->sequence, $history->entries));
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    private function runCommand(object $command): void
    {
        $this->app->make(CommandBus::class)->run($command);
    }
}
