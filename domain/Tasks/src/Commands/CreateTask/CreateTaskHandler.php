<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\CurrentRun;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Jobs\LinkMessagesToTask;
use Domain\Tasks\Jobs\LinkTaskToInbox;
use Domain\Tasks\Jobs\MarkNewTask;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run) {}

    /**
     * Creates the task with the next number, links it to the inbox its writer works in, to the messages it comes from and to what it names, and marks
     * it in the chat of the run that created it.
     *
     * @param  Actor  $actor
     * @param  CreateTaskData  $data
     * @return Generator<int, Job, mixed, Task>
     */
    public function handle(Actor $actor, CreateTaskData $data): Generator
    {
        $task = Task::create($actor, $data);

        yield new LinkTaskToInbox($task->id);
        yield new LinkMessagesToTask($task->id, $data->messages);
        yield new TaskMentionLinker($task->id);
        yield new MarkNewTask($task->id, $this->run->origin());

        return $task;
    }
}
