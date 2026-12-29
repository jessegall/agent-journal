<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ChooseTaskStart;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(ChooseTaskStartCommand::class)]
final readonly class ChooseTaskStartHandler extends CommandHandler
{
    /**
     * Writes down how the task starts.
     */
    public function handle(ChooseTaskStartCommand $command, Task $task): Generator
    {
        $task->chooseStart($command->start);

        yield HandOutTasks::of($task);
    }
}
