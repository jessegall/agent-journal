<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\GiveProjectToAgent;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

/**
 * The owner gives an agent a project's verified folder to work in, directly or in its own worktree, from its next
 * start; giving the same project and mode again changes nothing.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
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
