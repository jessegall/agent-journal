<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\UpdateTask;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\TaskMentionLinker;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskStartHolds;
use Generator;

#[Handles(UpdateTaskCommand::class)]
final readonly class UpdateTaskHandler extends CommandHandler
{
    public function __construct(private TaskAccess $access, private TaskStartHolds $holds) {}

    /**
     * Updates the task with the given changes, and links what it names now; starting a task nobody has takes it first.
     *
     * @param  UpdateTaskCommand  $command
     * @param  Task  $task
     * @param  Actor  $actor
     * @param  UpdateTaskData  $data
     * @return Generator<int, TaskMentionLinker, mixed, Task>
     */
    public function handle(UpdateTaskCommand $command, Task $task, Actor $actor, UpdateTaskData $data): Generator
    {
        if ($task->isTakenWith($data)) {
            $this->access->assertMayTake($actor, $task);

            $task->handTo(new Some($actor));
        }

        $this->access->assertMayWork($actor, $task);

        if ($data->status === TaskStatus::Started && $task->status->isNot(TaskStatus::Started)) {
            $this->holds->assertMayStart($task);
        }

        $task->updateWith($data);

        yield new TaskMentionLinker($command->taskId);

        return $task;
    }
}
