<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Models\Task;

#[Handles(UpdateTaskCommand::class)]
final readonly class UpdateTaskHandler extends CommandHandler
{
    public function handle(Task $task, UpdateTaskData $data): Task
    {
        $task->updateWith($data);

        return $task;
    }
}
