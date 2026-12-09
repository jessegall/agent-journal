<?php

declare(strict_types=1);

namespace App\Projects\Commands\PrepareSessionWorkspaces;

use App\Bus\Attributes\HandledBy;
use App\Projects\ProjectCommand;

/**
 * Gets every project a session works in ready for its container: the Git start recorded and the agent's worktree made;
 * only reserving a container start runs it.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(PrepareSessionWorkspacesHandler::class)]
final readonly class PrepareSessionWorkspacesCommand extends ProjectCommand
{
    public function __construct(public string $sessionId) {}
}
