<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\DeleteNote;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Notes\Commands\NoteCommand;
use Domain\Notes\Models\Note;

/**
 * Deletes a note.
 *
 * @extends NoteCommand<null>
 */
#[DeletesWork(Note::class)]
#[Policy(Note::class, Authorize::Delete)]
#[PageCommand(outcome: PageOutcome::List)]
final readonly class DeleteNoteCommand extends NoteCommand
{
    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
    ) {}
}
