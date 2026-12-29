<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\NoteTaskWake;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;

#[Handles(NoteTaskWakeCommand::class)]
final readonly class NoteTaskWakeHandler extends CommandHandler
{
    /**
     * Marks each started task of the agent, so the next time it is left standing it is taken back.
     */
    public function handle(NoteTaskWakeCommand $command): void
    {
        foreach (Task::query()->heldBy($command->actorId)->withStatuses(TaskStatus::Started)->inPartsById() as $task) {
            $task->noteWoken();
        }
    }
}
