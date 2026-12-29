<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MeetTaskWaits;

use Domain\Tasks\Jobs\EndApprovedChecks;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Jobs\HandOutTasks;
use Generator;

#[Handles(MeetTaskWaitsCommand::class)]
final readonly class MeetTaskWaitsHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * Meets the waits on the record and opens the tasks that are done waiting, with a line in the log of each.
     *
     * @param  MeetTaskWaitsCommand  $command
     * @return Generator<int, EndApprovedChecks|HandOutTasks|NotifyTaskChange>
     */
    public function handle(MeetTaskWaitsCommand $command): Generator
    {
        $tasks = Task::query()->awaiting($command->type, $command->subjectId)->with('waits')->get();

        foreach ($tasks as $task) {
            $met = $task->unmetWaits()->where('type', $command->type)->where('subject_id', $command->subjectId);
            $wait = $met->firstOrFail();

            $met->each->meet();

            if ($task->status->isNot(TaskStatus::Blocked)) {
                continue;
            }

            $isStillWaiting = $task->opens_when->is(OpensWhen::All)
                && $task->waits()->where('is_met', false)->exists();

            if ($isStillWaiting) {
                $task->noteWaitsChanged();

                continue;
            }

            $actor = $this->actors->actorOf($wait->actor_id);
            $text = __('tasks.waits.opened', ['line' => $command->line]);

            $task->unblock();

            $waits = $task->waits()->get();

            yield from EndApprovedChecks::of($waits, [$command->subjectId]);

            $waits->each->delete();

            $task->addLog($actor, CreateTaskLogData::new(text: $text));

            yield HandOutTasks::of($task);

            foreach ($task->holder_actor_id as $holderId) {
                yield new NotifyTaskChange($task->id, $holderId, $wait->actor_id, TaskNews::Opened);
            }
        }
    }
}
