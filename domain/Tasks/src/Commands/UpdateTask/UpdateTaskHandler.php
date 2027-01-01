<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseReader;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\WriterWork;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Tasks\Concerns\HandsTaskOver;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\EndApprovedChecks;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\MeetWaitsOnRecord;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskEndHolds;
use Domain\Tasks\Support\TaskStartHolds;
use Generator;

#[Handles(UpdateTaskCommand::class)]
final readonly class UpdateTaskHandler extends CommandHandler
{
    use HandsTaskOver;

    public function __construct(
        private TaskAccess $access,
        private TaskStartHolds $startHolds,
        private WriterWork $work,
        private TaskEndHolds $endHolds,
        private LinkReader $links,
        private CauseReader $causes,
    ) {}

    /**
     * Updates the task with the given changes, and links what it names now; starting a task nobody has takes it first.
     *
     * @param  UpdateTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  UpdateTaskData  $data
     * @return Generator<
     *     int,
     *     EndApprovedChecks|HandOutTasks|MeetWaitsOnRecord|TaskMentionLinker|TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices,
     *     mixed,
     *     Task,
     * >
     */
    public function handle(UpdateTaskCommand $command, Task $task, Actor $actor, UpdateTaskData $data): Generator
    {
        if ($task->isTakenWith($data)) {
            $this->access->assertMayTake($actor, $task);

            yield from $this->handOver($task, $actor);
        }

        $this->access->assertMayWork($actor, $task);

        $wasBlocked = $task->status->is(TaskStatus::Blocked);

        $hold = $this->holdOf($task, $actor, $data);
        $texts = $data->textsBeside([...$task->brief, ...$task->outcome]);

        // Only new words add to where the task's words came from.
        if (is_string($data->title) || is_string($data->brief)) {
            $task->keepWork($this->work->subjects());
        }

        if ($task->updateWith($data, new Some($actor), $hold)) {
            $record = RecordReference::of($task);
            $inboxIds = $this->links->idsLinkedTo($record, Inbox::class);
            $chain = $this->causes->causeOf($actor);
            $origin = EventOrigin::capture($actor, $chain);

            $task->recordEnd($origin, $inboxIds);

            yield from WithdrawTaskNotice::forHolder($command->taskId, $task->holder_actor_id);

            $line = __('tasks.waits.task.over', ['number' => $task->number]);

            yield new MeetWaitsOnRecord($record, $line);
        } else {
            yield from WithdrawTaskNotice::whenStarted($task);
        }

        if ($wasBlocked && $task->status->isNot(TaskStatus::Blocked)) {
            $waits = $task->waits()->get();

            yield from EndApprovedChecks::of($waits);

            $waits->each->delete();
        }

        $changedRank = $task->wasChanged(['priority', 'complexity']);
        $free = $task->status->is(TaskStatus::Open) && $task->holder_actor_id->isEmpty();

        if ($data->status === TaskStatus::Open || ($free && $changedRank)) {
            yield HandOutTasks::of($task);
        }

        if ($texts !== []) {
            yield new TaskMentionLinker($command->taskId, $texts);
        }

        return $task;
    }

    /**
     * Why another domain holds back what the values do to the task; none when nothing does.
     *
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  UpdateTaskData  $data
     * @return Option<TaskHold>
     */
    private function holdOf(Task $task, Actor $actor, UpdateTaskData $data): Option
    {
        return match (true) {
            $task->isStartedWith($data) => $this->startHolds->holdOf($task->id),
            $task->isCompletedWith($data) => $this->endHolds->holdOf($task->id, $actor),
            default => new None(),
        };
    }
}
