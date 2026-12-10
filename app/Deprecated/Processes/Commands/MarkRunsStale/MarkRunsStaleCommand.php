<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkRunsStale;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectTarget;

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
