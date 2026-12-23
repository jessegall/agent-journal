<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\CurrentRun;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\LinkMessagesToTask;
use Domain\Tasks\Jobs\LinkTaskToInbox;
use Domain\Tasks\Jobs\MarkNewTask;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskProjects;
use Domain\Tasks\Support\TaskReceivers;
use Generator;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private TaskReceivers $receivers,
        private TaskProjects $projects,
        private WorkingProjectReader $workingProjects,
    ) {}

    /**
     * Creates the task with the next number for who is to have it, links it to the inbox its writer works in, to the messages it comes from and to what it names, and marks
     * it in the chat of the run that created it.
     *
     * @param  Actor  $actor
     * @param  CreateTaskData  $data
     * @return Generator<int, Job, mixed, Task>
     */
    public function handle(Actor $actor, CreateTaskData $data): Generator
    {
        $holder = $data->holder->map($this->receivers->named(...))->getOrElse(new Some($actor));

        foreach ($holder as $receiver) {
            $this->receivers->assertMayGet($receiver, $actor);
        }

        $projectId = $data->project
            ->map($this->projects->named(...))
            ->getOrCall(fn (): Option => $this->workingProjects->projectOf($actor->actorId()));

        $task = Task::create($actor, $holder, $projectId, $data);

        yield new LinkTaskToInbox($task->id);
        yield new LinkMessagesToTask($task->id, $data->messages);
        yield new TaskMentionLinker($task->id);
        yield new MarkNewTask($task->id, $this->run->origin());

        foreach ($holder as $receiver) {
            yield new NotifyTaskChange($task->id, $receiver->actorId(), $actor->actorId(), TaskNews::Given);
        }

        return $task;
    }
}
