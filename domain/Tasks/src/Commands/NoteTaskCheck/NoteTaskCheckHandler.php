<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\NoteTaskCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Tasks\Data\TaskCheckNoteData;
use Domain\Tasks\Models\Task;

#[Handles(NoteTaskCheckCommand::class)]
final readonly class NoteTaskCheckHandler extends CommandHandler
{
    /**
     * Keeps the outcome of the last run on the wait; one that is gone by now is left out.
     */
    public function handle(NoteTaskCheckCommand $command, Task $task): void
    {
        foreach ($task->getWaits([$command->waitId]) as $wait) {
            $note = new TaskCheckNoteData($command->needsUser, $command->problem);

            $task->noteCheckProblem($wait, $note);
        }
    }
}
