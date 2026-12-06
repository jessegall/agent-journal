<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReleaseSessionProjects;

use App\Projects\ProjectCommand;

/**
 * Releases the projects of a session whose container is gone; only the end of a session's stop runs it.
 *
 * @extends ProjectCommand<null>
 */
final readonly class ReleaseSessionProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}
