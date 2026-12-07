<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;
use App\Projects\ProjectTarget;

/**
 * @extends ProjectCommand<null>
 */
#[HandledBy(TakeProjectFromAgentHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class TakeProjectFromAgentCommand extends ProjectCommand implements ProjectTarget
{
    public function __construct(public string $projectId, public string $agentId) {}

    public function owner(): ProjectOwner
    {
        return ProjectOwner::forProject($this->projectId);
    }
}
