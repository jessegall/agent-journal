<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\MoveNote;

use App\Bus\Command;
use Tests\Fixtures\CommandGroups\Notes\Contracts\NoteCommand;

/**
 * Moves a note into a project: it carries a project id but does not implement ProjectCommand.
 *
 * @extends Command<null>
 */
final readonly class MoveNoteCommand extends Command implements NoteCommand
{
    public function __construct(public string $noteId, public string $projectId) {}
}
