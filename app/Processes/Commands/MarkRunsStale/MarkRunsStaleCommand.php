<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkRunsStale;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectTarget;

/**
 * Marks every unfinished run of a project stale after its active rules changed: an admission not yet started is
 * refused, a running run starts no further segment.
 *
 * @extends ProcessCommand<int>
 */
#[HandledBy(MarkRunsStaleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Edit)]
final readonly class MarkRunsStaleCommand extends ProcessCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $reason) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
