<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTaskLog;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Support\TaskAccess;

#[Handles(CreateTaskLogCommand::class)]
final readonly class CreateTaskLogHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Writes the log line on the task for the actor.
     */
    public function handle(Task $task, Actor $actor, CreateTaskLogData $data): TaskLog
    {
        $this->access->assertMayWork($actor, $task);

        return $task->addLog($actor, $data);
    }
}
