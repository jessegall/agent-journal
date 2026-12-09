<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProjectWorktree;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * The owner removes an agent's clean worktree checkout while no session of it works in the project; its branch stays.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(RemoveProjectWorktreeHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Delete)]
final readonly class RemoveProjectWorktreeCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $worktreeId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
