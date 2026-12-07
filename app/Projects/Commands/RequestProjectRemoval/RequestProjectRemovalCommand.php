<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectRemoval;

use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * Requests the project's removal from the sessions that work in it, which refuse while one still does; only an
 * action that removes the project runs it.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(RequestProjectRemovalHandler::class)]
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
