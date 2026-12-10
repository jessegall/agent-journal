<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ReattachProjectFolder;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

/**
 * The owner brings a removed project's folder back: it is prepared and verified again, and agents need new grants.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class ReattachProjectFolderCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
