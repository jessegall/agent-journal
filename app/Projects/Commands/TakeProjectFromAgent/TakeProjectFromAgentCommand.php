<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Projects\Dtos\ProjectOwner;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class TakeProjectFromAgentCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $agentId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
