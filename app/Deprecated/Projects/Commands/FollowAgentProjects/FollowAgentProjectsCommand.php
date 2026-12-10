<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\FollowAgentProjects;

use App\Deprecated\Projects\ProjectCommand;

/**
 * Makes the session follow its agent's projects after they changed; only an action that changed them runs it.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class FollowAgentProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}
