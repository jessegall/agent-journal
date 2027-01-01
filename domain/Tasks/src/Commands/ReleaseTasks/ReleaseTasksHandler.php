<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReleaseTasks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;

#[Handles(ReleaseTasksCommand::class)]
final readonly class ReleaseTasksHandler extends CommandHandler
{
    /**
     * Leaves each task the actor still has without a holder.
     */
    public function handle(ReleaseTasksCommand $command): void
    {
        foreach (Task::query()->heldBy($command->actorId)->inPartsById() as $task) {
            if ($command->reopensWork) {
                $task->releaseFromDeletedAgent();
            } else {
                $task->loseHolder();
            }
        }
    }
}
