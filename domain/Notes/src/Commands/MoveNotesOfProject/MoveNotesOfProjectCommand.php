<?php

declare(strict_types=1);

namespace Domain\Notes\Commands\MoveNotesOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Notes\Commands\NoteCommand;

/**
 * Takes every note out of a project that is about to be deleted or was joined to another.
 *
 * @extends NoteCommand<null>
 */
#[InternalCommand]
final readonly class MoveNotesOfProjectCommand extends NoteCommand
{
    /**
     * @param  string  $projectId
     * @param  Option<string>  $destinationId  the project they go to; none for notes that stay without one
     */
    public function __construct(public string $projectId, public Option $destinationId = new None()) {}
}
