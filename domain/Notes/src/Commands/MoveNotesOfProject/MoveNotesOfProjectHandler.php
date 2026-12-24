<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\MoveNotesOfProject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Notes\Models\Note;

#[Handles(MoveNotesOfProjectCommand::class)]
final readonly class MoveNotesOfProjectHandler extends CommandHandler
{
    /**
     * Moves each note as it is: nobody changed what it says.
     */
    public function handle(MoveNotesOfProjectCommand $command): void
    {
        foreach (Note::query()->forProject($command->projectId)->byTitle()->lockForUpdate()->get() as $note) {
            $note->moveTo($command->destinationId);
        }
    }
}
