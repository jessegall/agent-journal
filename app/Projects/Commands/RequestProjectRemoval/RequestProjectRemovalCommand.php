<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectRemoval;

use App\Projects\ProjectCommand;

/**
 * Asks the sessions that hold the project whether it may change; only an action that changes the project runs it.
 *
 * @extends ProjectCommand<null>
 */
final readonly class RequestProjectRemovalCommand extends ProjectCommand
{
    public function __construct(
        public string $projectId,
    ) {}
}
