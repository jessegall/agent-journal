<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\CreateNote;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Notes\Commands\NoteCommand;
use Domain\Notes\Data\CreateNoteData;
use Domain\Notes\Resources\NoteResource;

/**
 * Creates a note with the next note number.
 *
 * @extends NoteCommand<NoteResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateNoteCommand extends NoteCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateNoteData $data,
    ) {}
}
