<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTaskLog;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLog;
use Domain\Tasks\Support\TaskAccess;
use Generator;

#[Handles(CreateTaskLogCommand::class)]
final readonly class CreateTaskLogHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access) {}

    /**
     * Writes the log line on the task for the actor.
     *
     * @param  CreateTaskLogCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @return Generator<int, TellWorkerOfComments, mixed, TaskLog>
     */
    public function handle(CreateTaskLogCommand $command, Task $task, Actor $actor): Generator
    {
        $this->access->assertMayWork($actor, $task);

        $log = $task->addLog($actor, $command->data);

        yield new TellWorkerOfComments($command->taskId);

        return $log;
    }
}
