<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MoveTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskProjectFinder;
use Generator;

#[Handles(MoveTaskCommand::class)]
final readonly class MoveTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskProjectFinder $projects) {}

    /**
     * Moves the task, and notifies its holder when it was working on it, as it would go on in the wrong folder.
     *
     * @param  MoveTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  MoveTaskData  $data
     * @return Generator<int, HandOutTasks|NotifyTaskChange|WithdrawTaskNotice, mixed, Task>
     */
    public function handle(MoveTaskCommand $command, Task $task, Actor $actor, MoveTaskData $data): Generator
    {
        $this->access->assertMayHandOver($actor, $task);

        $wasInHand = $task->status->isWorkedOn();

        $projectId = $this->projects->named($data->project);

        if ($task->moveTo($projectId)) {
            yield HandOutTasks::of($task);

            yield from WithdrawTaskNotice::whenStarted($task);
        }

        if (! $wasInHand || $task->status->isWorkedOn()) {
            return $task;
        }

        foreach ($task->holder_actor_id as $holderId) {
            yield new NotifyTaskChange($command->taskId, $holderId, $actor->actorId(), TaskNews::Moved);
        }

        return $task;
    }
}
