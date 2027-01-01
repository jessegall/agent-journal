<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\TellWorkersOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Jobs\WithdrawTaskNotices;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskGiver;
use Generator;

#[Handles(AssignTaskCommand::class)]
final readonly class AssignTaskHandler extends CommandHandler
{
    public function __construct(private TaskGiver $giver) {}

    /**
     * Gives the task to who was named and notifies it; giving it to who has it already changes nothing.
     *
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  AssignTaskData  $data
     * @return Generator<
     *     int,
     *     HandOutTasks|NotifyTaskChange|TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices,
     *     mixed,
     *     Task,
     * >
     */
    public function handle(Task $task, Actor $actor, AssignTaskData $data): Generator
    {
        yield from $this->giver->give([$task], $data->holder, $actor);

        yield HandOutTasks::of($task);

        return $task;
    }
}
