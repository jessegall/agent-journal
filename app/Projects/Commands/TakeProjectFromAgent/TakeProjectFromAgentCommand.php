<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;

/**
 * @extends ProjectCommand<null>
 */
#[HandledBy(TakeProjectFromAgentHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class TakeProjectFromAgentCommand extends ProjectCommand
{
    public function __construct(public string $projectId, public string $agentId) {}
}
