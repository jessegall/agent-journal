<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestProjectRemoval;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

/**
 * Requests the project's removal from the sessions that work in it, which refuse while one still does; only an
 * action that removes the project runs it.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class RequestProjectRemovalCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(
        public string $projectId,
    ) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
