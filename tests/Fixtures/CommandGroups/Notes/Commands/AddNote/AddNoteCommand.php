<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\AddNote;

use App\Bus\Command;
use App\Projects\Contracts\ProjectCommand;
use App\Projects\Dtos\ProjectOwner;
use Tests\Fixtures\CommandGroups\Notes\Contracts\NoteCommand;

/**
 * Adds a note to a project: it implements its group and, carrying a project id, ProjectCommand.
 *
 * @extends Command<null>
 */
final readonly class AddNoteCommand extends Command implements NoteCommand, ProjectCommand
{
    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::ofProject($this->projectId);
    }
}
