<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTaskLog;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;

#[Handles(CreateTaskLogCommand::class)]
final readonly class CreateTaskLogHandler extends CommandHandler
{
    /**
     * Writes the log line on the task for the actor.
     */
    public function handle(Task $task, Actor $actor, CreateTaskLogData $data): TaskLog
    {
        return TaskLog::create($task, $actor, $data);
    }
}
