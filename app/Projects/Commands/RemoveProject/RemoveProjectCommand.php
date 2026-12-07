<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * The owner disconnects a project while it keeps no worktree: its folder, exported here or linked from another
 * machine, leaves the projects agents may use and its agents leave it; its contents, history and ids stay.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(RemoveProjectHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Delete)]
final readonly class RemoveProjectCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
