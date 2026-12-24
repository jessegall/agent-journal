<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\DeleteNote;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Notes\Commands\NoteCommand;
use Domain\Notes\Models\Note;

/**
 * Deletes a note.
 *
 * @extends NoteCommand<null>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteNoteCommand extends NoteCommand
{
    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
    ) {}
}
