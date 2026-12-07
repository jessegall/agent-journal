<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReleaseSessionProjects;

use App\Bus\Attributes\HandledBy;
use App\Projects\ProjectCommand;

/**
 * Releases the projects of a session whose container is gone; only the ending of a session runs it.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(ReleaseSessionProjectsHandler::class)]
final readonly class ReleaseSessionProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}
