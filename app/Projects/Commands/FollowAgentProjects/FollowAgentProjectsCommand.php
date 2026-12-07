<?php

declare(strict_types=1);

namespace App\Projects\Commands\FollowAgentProjects;

use App\Bus\Attributes\HandledBy;
use App\Projects\ProjectCommand;

/**
 * Makes the session follow its agent's projects after they changed; only an action that changed them runs it.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(FollowAgentProjectsHandler::class)]
final readonly class FollowAgentProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}
