<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\HandOutTasks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\HandOutTasks;
use Generator;

#[Handles(HandOutTasksCommand::class)]
final readonly class HandOutTasksHandler extends CommandHandler
{
    /**
     * Puts the hand-out on the queue.
     *
     * @param  HandOutTasksCommand  $command
     * @return Generator<int, HandOutTasks>
     */
    public function handle(HandOutTasksCommand $command): Generator
    {
        yield new HandOutTasks($command->projectId);
    }
}
