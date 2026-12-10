<?php

declare(strict_types=1);

namespace App\Projects\Commands\ReattachProjectFolder;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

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
