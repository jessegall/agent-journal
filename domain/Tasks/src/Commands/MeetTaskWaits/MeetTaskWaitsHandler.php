<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MeetTaskWaits;

use Domain\Tasks\Jobs\EndApprovedChecks;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\QueryLimit;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Enums\OpensWhen;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Jobs\HandOutTasks;
use Generator;

#[Handles(MeetTaskWaitsCommand::class)]
final readonly class MeetTaskWaitsHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * Meets the waits on the records and opens the tasks that are done waiting, with a line in the log of each.
     *
     * @param  MeetTaskWaitsCommand  $command
     * @return Generator<int, EndApprovedChecks|HandOutTasks|NotifyTaskChange>
     */
    public function handle(MeetTaskWaitsCommand $command): Generator
    {
        $tasksAtOnce = intdiv(QueryLimit::RECORD_LIMIT, BlockTaskData::WAITS_LIMIT);

        foreach (array_chunk(self::waitingTaskIds($command), $tasksAtOnce) as $taskIds) {
            foreach (Task::query()->whereKey($taskIds)->with('waits')->get() as $task) {
                yield from $this->meet($task, $command);
            }
        }
    }

    /**
     * The tasks that wait for one of the records, each once, in the order of their ids.
     *
     * @param  MeetTaskWaitsCommand  $command
     * @return list<string>
     */
    private static function waitingTaskIds(MeetTaskWaitsCommand $command): array
    {
        $taskIds = [];

        foreach (array_chunk($command->subjectIds, QueryLimit::RECORD_LIMIT) as $subjectIds) {
            $waits = TaskWait::queryUnder(Task::query())->outstanding($command->type)->onSubjects($subjectIds);

            foreach ($command->waiterActorIds as $waiterIds) {
                $waits->forActorIds($waiterIds);
            }

            foreach ($waits->textsOf('task_id') as $taskId) {
                $taskIds[$taskId] = $taskId;
            }
        }

        ksort($taskIds);

        return array_values($taskIds);
    }

    /**
     * Meets the waits of one task and opens it when it waits for nothing else.
     *
     * @param  Task  $task
     * @param  MeetTaskWaitsCommand  $command
     * @return Generator<int, EndApprovedChecks|HandOutTasks|NotifyTaskChange>
     */
    private function meet(Task $task, MeetTaskWaitsCommand $command): Generator
    {
        $met = $task->unmetWaits()->where('type', $command->type)->whereIn('subject_id', $command->subjectIds);

        foreach ($command->waiterActorIds as $waiterIds) {
            $met = $met->whereIn('actor_id', $waiterIds);
        }

        $wait = $met->firstOrFail();

        $met->each->meet();

        if ($task->status->isNot(TaskStatus::Blocked)) {
            return;
        }

        if ($task->opens_when->is(OpensWhen::All) && $task->unmetWaits()->isNotEmpty()) {
            $task->noteWaitsChanged();

            return;
        }

        $actor = $this->actors->actorOf($wait->actor_id);
        $text = __('tasks.waits.opened', ['line' => $command->line]);

        $task->unblock();

        yield from EndApprovedChecks::of($task->waits, $met->pluck('subject_id')->values()->all());

        $task->waits->each->delete();

        $task->addLog($actor, CreateTaskLogData::new(text: $text));

        yield HandOutTasks::of($task);

        foreach ($task->holder_actor_id as $holderId) {
            yield new NotifyTaskChange($task->id, $holderId, $wait->actor_id, TaskNews::Opened);
        }
    }
}
