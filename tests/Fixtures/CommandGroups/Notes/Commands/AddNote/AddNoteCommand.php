<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\AddNote;

use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;
use Tests\Fixtures\CommandGroups\Notes\NoteCommand;

/**
 * Adds a note to a project: it implements its group and, carrying a project id, ProjectTarget.
 *
 * @extends NoteCommand<null>
 */
#[HandledBy(AddNoteHandler::class)]
final readonly class AddNoteCommand extends NoteCommand implements ProjectTarget
{
    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
