<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\JoinTasksOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Jobs\WithdrawTaskNotice;
use Domain\Tasks\Models\Task;
use Generator;

#[Handles(JoinTasksOfProjectCommand::class)]
final readonly class JoinTasksOfProjectHandler extends CommandHandler
{
    /**
     * Moves each task as it is: the folder stays the same, so the work on it goes on.
     *
     * @param  JoinTasksOfProjectCommand  $command
     * @return Generator<int, WithdrawTaskNotice>
     */
    public function handle(JoinTasksOfProjectCommand $command): Generator
    {
        foreach (Task::query()->ofProject($command->projectId)->lowestNumberFirst()->lockForUpdate()->get() as $task) {
            $task->joinProject($command->holdingProjectId);

            yield from WithdrawTaskNotice::whenStarted($task);
        }
    }
}
