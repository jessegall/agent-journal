<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\RenameNote;

use App\Bus\Attributes\HandledBy;
use Tests\Fixtures\CommandGroups\Notes\NoteCommand;

/**
 * Renames a note: its handler skips the handler base of its subject.
 *
 * @extends NoteCommand<null>
 */
#[HandledBy(RenameNoteHandler::class)]
final readonly class RenameNoteCommand extends NoteCommand {}
