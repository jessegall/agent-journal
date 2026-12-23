<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\UndockTask;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Generator;

#[Handles(DeleteTaskCommand::class)]
final readonly class DeleteTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Deletes the task and takes it out of every dock.
     *
     * @param  DeleteTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @return Generator<int, UndockTask|WithdrawTaskNotice>
     */
    public function handle(DeleteTaskCommand $command, Task $task, Actor $actor): Generator
    {
        $this->access->assertMayHandOver($actor, $task);

        $task->delete();

        yield from WithdrawTaskNotice::forHolder($command->taskId, $task->holder_actor_id);
        yield new UndockTask($command->taskId);
    }
}
