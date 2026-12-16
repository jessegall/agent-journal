<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\DockNewTask;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    /**
     * Creates the task with the next number, and docks it in the chat its writer works in.
     *
     * @param  Actor  $actor
     * @param  CreateTaskData  $data
     * @return Generator<int, DockNewTask, mixed, Task>
     */
    public function handle(Actor $actor, CreateTaskData $data): Generator
    {
        $task = Task::create($actor, $data);

        yield new DockNewTask($task->id);

        return $task;
    }
}
