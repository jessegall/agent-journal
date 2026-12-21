<?php

declare(strict_types=1);

namespace Domain\Tasks\Commands\JoinTasksOfProject;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Tasks\Commands\TaskCommand;

/**
 * Puts the tasks of a project that turned out to be the same folder as another one in that other project.
 *
 * @extends TaskCommand<null>
 */
#[InternalCommand]
final readonly class JoinTasksOfProjectCommand extends TaskCommand
{
    public function __construct(public string $projectId, public string $holdingProjectId) {}
}
