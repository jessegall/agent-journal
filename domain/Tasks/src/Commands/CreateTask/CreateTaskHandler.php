<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    /**
     * Creates the task with the next number.
     */
    public function handle(Actor $actor, CreateTaskData $data): Task
    {
        return Task::create($actor, $data);
    }
}
