<?php

declare(strict_types=1);

namespace App\Projects\Commands\GiveProjectToAgent;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * The owner gives an agent a project's verified folder to work in, directly or in its own worktree, from its next
 * start; giving the same project and mode again changes nothing.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(GiveProjectToAgentHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class GiveProjectToAgentCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
        public string $agentId,
        public WorkspaceMode $mode,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
