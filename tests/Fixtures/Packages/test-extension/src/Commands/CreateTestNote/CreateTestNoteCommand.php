<?php

declare(strict_types=1);

namespace Domain\TestExtension\Commands\CreateTestNote;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\Resources\NoteResource;

/**
 * Creates a note.
 *
 * @extends Command<NoteResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class CreateTestNoteCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(public CreateNoteData $data) {}
}
