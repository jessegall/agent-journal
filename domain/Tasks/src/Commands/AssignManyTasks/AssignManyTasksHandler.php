<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignManyTasks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\AssignedTasksData;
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

#[Handles(AssignManyTasksCommand::class)]
final readonly class AssignManyTasksHandler extends CommandHandler
{
    public function __construct(private TaskGiver $giver) {}

    /**
     * Gives the tasks to who was named, and names each of them.
     *
     * @param  list<Task>  $tasks
     * @param  Actor  $actor
     * @param  AssignTaskData  $data
     * @return Generator<int, HandOutTasks|NotifyTaskChange|TellWorkerOfComments|TellWorkersOfComments|WithdrawTaskNotice|WithdrawTaskNotices, mixed, AssignedTasksData>
     */
    public function handle(array $tasks, Actor $actor, AssignTaskData $data): Generator
    {
        yield from $this->giver->give($tasks, $data->holder, $actor);

        yield new HandOutTasks();

        return AssignedTasksData::ofTasks($tasks);
    }
}
