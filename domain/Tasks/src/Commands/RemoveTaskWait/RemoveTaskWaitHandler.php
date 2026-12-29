<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskWait;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;

#[Handles(RemoveTaskWaitCommand::class)]
final readonly class RemoveTaskWaitHandler extends CommandHandler
{
    /**
     * Removes the wait; a task left with nothing to wait for stays blocked and needs a user.
     */
    public function handle(RemoveTaskWaitCommand $command, Task $task, Actor $actor): void
    {
        $task->dropWaits($actor, $task->waits()->whereKey($command->waitId)->get());
    }
}
