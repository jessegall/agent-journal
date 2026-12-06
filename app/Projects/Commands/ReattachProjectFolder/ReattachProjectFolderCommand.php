<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;
use App\Projects\ReadsProjectTarget;

/**
 * The owner brings a removed project's folder back: it is prepared and verified again, and agents need new grants.
 *
 * @extends ProjectCommand<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class ReattachProjectFolderCommand extends ProjectCommand implements ProjectTarget
{
    use ReadsProjectTarget;

    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
