<?php

declare(strict_types=1);

namespace Tests\Fixtures\CommandGroups\Notes\Commands\AddNote;

use App\Projects\ProjectTarget;
use App\Projects\ReadsProjectTarget;
use App\Projects\Dtos\ProjectOwner;
use Tests\Fixtures\CommandGroups\Notes\NoteCommand;

/**
 * Adds a note to a project: it implements its group and, carrying a project id, ProjectTarget.
 *
 * @extends NoteCommand<null>
 */
final readonly class AddNoteCommand extends NoteCommand implements ProjectTarget
{
    use ReadsProjectTarget;

    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
