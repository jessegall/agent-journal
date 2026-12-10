<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote;

use Tests\Fixtures\CommandGroups\Notes\NoteCommand;

/**
 * Moves a note into a project: it carries a project id but does not implement ProjectTarget.
 *
 * @extends NoteCommand<null>
 */
final readonly class MoveNoteCommand extends NoteCommand {
    public function __construct(public string $noteId, public string $projectId) {}
}
