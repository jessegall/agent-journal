<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\TakeProjectFromAgent;

use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\ProjectCommand;
use App\Deprecated\Projects\ProjectTarget;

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
