<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Tasks\Jobs\EndApprovedChecks;
use Domain\Tasks\Jobs\MeetWaitsOnRecord;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Generator;

#[Handles(DeleteTaskCommand::class)]
final readonly class DeleteTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Deletes the task, and takes back what its holder was still to be told of it.
     *
     * @param  DeleteTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @return Generator<int, EndApprovedChecks|MeetWaitsOnRecord|WithdrawTaskNotice>
     */
    public function handle(DeleteTaskCommand $command, Task $task, Actor $actor): Generator
    {
        $this->access->assertMayHandOver($actor, $task);

        $record = RecordReference::of($task);

        $waits = $task->waits()->get();

        yield from EndApprovedChecks::of($waits);

        $task->delete();

        yield new MeetWaitsOnRecord($record, __('tasks.waits.deleted'));

        yield from WithdrawTaskNotice::forHolder($command->taskId, $task->holder_actor_id);
    }
}
