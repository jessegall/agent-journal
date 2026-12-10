<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\PrepareSessionWorkspaces;

use App\Deprecated\Projects\ProjectCommand;

/**
 * Gets every project a session works in ready for its container: the Git start recorded and the agent's worktree made;
 * only reserving a container start runs it.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class PrepareSessionWorkspacesCommand extends ProjectCommand
{
    public function __construct(public string $sessionId) {}
}
