<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(UpdateTaskCommand::class)]
final readonly class UpdateTaskHandler extends CommandHandler
{
    /**
     * Updates the task with the given changes, and links what it names now.
     *
     * @param  UpdateTaskCommand  $command
     * @param  Task  $task
     * @param  UpdateTaskData  $data
     * @return Generator<int, TaskMentionLinker, mixed, Task>
     */
    public function handle(UpdateTaskCommand $command, Task $task, UpdateTaskData $data): Generator
    {
        $task->updateWith($data);

        yield new TaskMentionLinker($command->taskId);

        return $task;
    }
}
