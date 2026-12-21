<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\DockNewTask;
use Domain\Tasks\Jobs\LinkTaskToInbox;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    /**
     * Creates the task with the next number, links it to the inbox its writer works in and to what it names, and docks it.
     *
     * @param  Actor  $actor
     * @param  CreateTaskData  $data
     * @return Generator<int, Job, mixed, Task>
     */
    public function handle(Actor $actor, CreateTaskData $data): Generator
    {
        $task = Task::create($actor, $data);

        yield new LinkTaskToInbox($task->id);
        yield new TaskMentionLinker($task->id);
        yield new DockNewTask($task->id);

        return $task;
    }
}
