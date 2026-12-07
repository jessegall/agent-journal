<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\AddNote;

use Tests\Fixtures\CommandGroups\Notes\Commands\Support\NoteCommandHandler;

/**
 * Adds a note: it extends the handler base of its subject.
 */
final readonly class AddNoteHandler extends NoteCommandHandler
{
    public function handle(AddNoteCommand $command): void {}
}
