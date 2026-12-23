<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\CreateNote;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Models\Note;

#[Handles(CreateNoteCommand::class)]
final readonly class CreateNoteHandler extends CommandHandler
{
    /**
     * Creates the note.
     */
    public function handle(Actor $actor, CreateNoteData $data): Note
    {
        return Note::create($actor, $data);
    }
}
