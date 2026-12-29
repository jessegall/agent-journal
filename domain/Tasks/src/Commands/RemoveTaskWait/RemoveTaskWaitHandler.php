<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\RemoveTaskWait;

use Domain\Tasks\Jobs\EndApprovedChecks;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(RemoveTaskWaitCommand::class)]
final readonly class RemoveTaskWaitHandler extends CommandHandler
{
    /**
     * Removes the wait; a task left with nothing to wait for stays blocked and needs a user.
     *
     * @param  RemoveTaskWaitCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @return Generator<int, EndApprovedChecks>
     */
    public function handle(RemoveTaskWaitCommand $command, Task $task, Actor $actor): Generator
    {
        $waits = $task->waits()->whereKey($command->waitId)->get();

        $task->dropWaits($actor, $waits);

        yield from EndApprovedChecks::of($waits);
    }
}
