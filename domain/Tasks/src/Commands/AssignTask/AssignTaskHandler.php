<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\AssignTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Enums\HandoverReason;
use Domain\Tasks\Jobs\TellNewHolder;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;
use Generator;

#[Handles(AssignTaskCommand::class)]
final readonly class AssignTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskReceivers $receivers) {}

    /**
     * Gives the task to who was named and tells it; giving it to who has it already changes nothing.
     *
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  AssignTaskData  $data
     * @return Generator<int, TellNewHolder, mixed, Task>
     */
    public function handle(Task $task, Actor $actor, AssignTaskData $data): Generator
    {
        $this->access->assertMayHandOver($actor, $task);

        $receiver = $this->receivers->named($data->holder);

        if ($task->isWith($receiver)) {
            return $task;
        }

        foreach ($receiver as $holder) {
            $this->receivers->assertMayGet($holder, $actor);
        }

        $task->handTo($receiver);

        foreach ($receiver as $holder) {
            yield new TellNewHolder($task->id, $holder->actorId(), $actor->actorId(), HandoverReason::Given);
        }

        return $task;
    }
}
