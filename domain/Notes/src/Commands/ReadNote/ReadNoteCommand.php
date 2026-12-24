<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\ReadNote;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Notes\Commands\NoteCommand;
use Domain\Notes\Models\Note;
use Domain\Notes\Resources\NoteResource;

/**
 * Gives a note whole to an agent and says so in its chat.
 *
 * @extends NoteCommand<NoteResource>
 */
#[InternalCommand]
final readonly class ReadNoteCommand extends NoteCommand
{
    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
    ) {}
}
