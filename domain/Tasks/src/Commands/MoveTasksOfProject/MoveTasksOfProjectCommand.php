<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\MoveTasksOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Tasks\Commands\TaskCommand;

/**
 * Takes every task out of a project that is about to be deleted; those nobody has go to the user who deletes it.
 *
 * @extends TaskCommand<null>
 */
#[InternalCommand]
final readonly class MoveTasksOfProjectCommand extends TaskCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $projectId
     * @param  string  $destination  the project they go to, or none
     */
    public function __construct(public string $projectId, public string $destination) {}
}
