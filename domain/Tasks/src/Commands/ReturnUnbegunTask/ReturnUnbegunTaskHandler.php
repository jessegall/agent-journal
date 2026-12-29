<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\ReturnUnbegunTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\OnlineGiverReader;
use Generator;

#[Handles(ReturnUnbegunTaskCommand::class)]
final readonly class ReturnUnbegunTaskHandler extends CommandHandler
{
    public function __construct(private OnlineGiverReader $givers) {}

    /**
     * Gives the task back when the agent still has it started as it was handed out.
     *
     * @param  ReturnUnbegunTaskCommand  $command
     * @param  Task  $task
     * @return Generator<int, HandOutTasks|WithdrawTaskNotice>
     */
    public function handle(ReturnUnbegunTaskCommand $command, Task $task): Generator
    {
        $isAsHanded = $task->status->is(TaskStatus::Started)
            && $task->holder_actor_id->select($command->actorId)->isDefined()
            && $task->holder_revision === $command->holderRevision;

        if (! $isAsHanded) {
            return;
        }

        yield from WithdrawTaskNotice::forHolder($task->id, new Some($command->actorId));

        $task->takeBack($this->givers->giverOf($task->asResource()));

        yield HandOutTasks::of($task);
    }
}
