<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\UndockTask;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(DeleteTaskCommand::class)]
final readonly class DeleteTaskHandler extends CommandHandler
{
    /**
     * Deletes the task and takes it out of every dock.
     */
    public function handle(DeleteTaskCommand $command, Task $task): Generator
    {
        $task->delete();

        yield new UndockTask($command->taskId);
    }
}
