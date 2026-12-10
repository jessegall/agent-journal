<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\AdmitSessionProjects;

use App\Deprecated\Projects\ProjectCommand;

/**
 * Admits the session to its projects; only the start of a session's first turn runs it.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class AdmitSessionProjectsCommand extends ProjectCommand
{
    public function __construct(
        public string $sessionId,
    ) {}
}
