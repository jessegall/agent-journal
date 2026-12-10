<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\DeleteTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;

#[Handles(DeleteTaskCommand::class)]
final readonly class DeleteTaskHandler extends CommandHandler
{
    /**
     * Deletes the task.
     */
    public function handle(Task $task): void
    {
        $task->delete();
    }
}
