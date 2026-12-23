<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\StartNextTask;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Support\NextTaskReader;
use Generator;

#[Handles(StartNextTaskCommand::class)]
final readonly class StartNextTaskHandler extends CommandHandler
{
    public function __construct(private NextTaskReader $tasks) {}

    /**
     * Starts the task the agent can start next, read and locked as it is now, and gives it back; none when nothing is left
     * for the agent where it works.
     *
     * @param  StartNextTaskCommand  $command
     * @return Generator<int, WithdrawTaskNotice, mixed, Option<Task>>
     */
    public function handle(StartNextTaskCommand $command): Generator
    {
        $next = $this->tasks->lockStartableBy($command->actorId);

        foreach ($next as $task) {
            $task->updateWith(UpdateTaskData::fromTaskStatus(TaskStatus::Started));

            yield from WithdrawTaskNotice::whenStarted($task);
        }

        return $next;
    }
}
