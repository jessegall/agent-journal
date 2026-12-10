<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RemoveProject;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

/**
 * The owner disconnects a project while it keeps no worktree: its folder, exported here or linked from another
 * machine, leaves the projects agents may use and its agents leave it; its contents, history and ids stay.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveProjectCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
