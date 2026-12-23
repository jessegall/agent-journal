<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Jobs\TellWorkerOfComments;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;
use Generator;

#[Handles(AssignTaskCommand::class)]
final readonly class AssignTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the task to who was named and notifies it; giving it to who has it already changes nothing.
     *
     * @param  AssignTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  AssignTaskData  $data
     * @return Generator<int, NotifyTaskChange|TellWorkerOfComments|WithdrawTaskNotice, mixed, Task>
     */
    public function handle(AssignTaskCommand $command, Task $task, Actor $actor, AssignTaskData $data): Generator
    {
        $this->access->assertMayHandOver($actor, $task);

        $receiver = $this->receivers->named($data->holder);

        if ($task->isWith($receiver)) {
            return $task;
        }

        foreach ($receiver as $holder) {
            $this->receivers->assertMayGet($holder, $actor);
        }

        $previousHolderId = $task->handTo($receiver, new Some($actor));

        yield from WithdrawTaskNotice::forHolder($command->taskId, $previousHolderId);
        yield new TellWorkerOfComments($command->taskId);

        foreach ($receiver as $holder) {
            yield new NotifyTaskChange($command->taskId, $holder->actorId(), $actor->actorId(), TaskNews::Given);
        }

        return $task;
    }
}
