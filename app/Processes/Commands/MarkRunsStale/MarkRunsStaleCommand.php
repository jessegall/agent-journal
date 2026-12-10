<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkRunsStale;

use App\Processes\ProcessCommand;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;

/**
 * Marks every unfinished run of a project stale after its active rules changed: an admission not yet started is
 * refused, a running run starts no further segment.
 *
 * @extends ProcessCommand<int>
 *
 * @deprecated
 */
final readonly class MarkRunsStaleCommand extends ProcessCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $reason) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
