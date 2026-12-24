<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\UpdateNote;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Notes\Commands\NoteCommand;
use Domain\Notes\Data\UpdateNoteData;
use Domain\Notes\Models\Note;
use Domain\Notes\Resources\NoteResource;

/**
 * Changes a note.
 *
 * @extends NoteCommand<NoteResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UpdateNoteCommand extends NoteCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Note::class)]
        public string $noteId,
        public UpdateNoteData $data,
    ) {}
}
