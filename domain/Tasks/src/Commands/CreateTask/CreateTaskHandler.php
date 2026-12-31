<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\CreateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\WriterWork;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\CurrentRun;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Jobs\LinkMessagesToTask;
use Domain\Tasks\Jobs\LinkTaskToInbox;
use Domain\Tasks\Jobs\MarkNewTask;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskProjectFinder;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Jobs\HandOutTasks;
use Generator;

#[Handles(CreateTaskCommand::class)]
final readonly class CreateTaskHandler extends CommandHandler
{
    public function __construct(
        private CurrentRun $run,
        private TaskReceivers $receivers,
        private TaskProjectFinder $projects,
        private WorkingProjectReader $workingProjects,
        private InboxesApi $inboxes,
        private CommandBus $commands,
        private WriterWork $work,
    ) {}

    /**
     * Creates the task and links it to its explicit chat or to the writer's work and the records it names.
     *
     * @param  CreateTaskCommand  $command
     * @param  Actor  $actor
     * @return Generator<int, HandOutTasks|Job, mixed, Task>
     */
    public function handle(CreateTaskCommand $command, Actor $actor): Generator
    {
        $data = $command->data;
        $holder = $data->holder->map($this->receivers->named(...))->getOrElse(new Some($actor));

        foreach ($holder as $receiver) {
            $this->receivers->assertMayGet($receiver, $actor);
        }

        $projectId = $data->project
            ->map($this->projects->named(...))
            ->getOrCall(fn (): Option => $this->workingProjects->projectOf($actor->actorId()));

        $task = Task::create($actor, $holder, $projectId, $data);

        $task->keepWork($this->work->subjects());

        if ($command->inboxId->isEmpty()) {
            yield new LinkTaskToInbox($task->id);
        }

        foreach ($command->inboxId as $inboxId) {
            $this->linkToChat($task, $actor, $inboxId);
        }

        yield new LinkMessagesToTask($task->id, $data->messages);
        yield new TaskMentionLinker($task->id, [...$task->brief]);

        if ($command->inboxId->isEmpty()) {
            yield new MarkNewTask($task->id, $this->run->origin());
        }

        foreach ($holder as $receiver) {
            yield new NotifyTaskChange($task->id, $receiver->actorId(), $actor->actorId(), TaskNews::Given);
        }

        yield HandOutTasks::of($task);

        return $task;
    }

    /**
     * Links the task in its creation transaction after checking the explicit chat.
     */
    private function linkToChat(Task $task, Actor $actor, string $inboxId): void
    {
        $writable = InboxFilters::writableBy($actor)->only($inboxId);

        if (! $this->inboxes->exists($writable)) {
            throw TaskRefused::chatUnavailable();
        }

        $source = RecordReference::of($task);
        $target = RecordReference::to(Inbox::class, $inboxId);

        $this->commands->dispatch(new CreateLinkCommand($source->toText(), $target->toText()));
    }
}
