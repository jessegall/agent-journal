<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProjectWorktree;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * The owner removes an agent's clean worktree checkout while no session of it works in the project; its branch stays.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveProjectWorktreeCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $worktreeId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
