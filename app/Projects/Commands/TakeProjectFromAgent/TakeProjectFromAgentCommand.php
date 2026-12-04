<?php

declare(strict_types=1);

namespace App\Projects\Commands\TakeProjectFromAgent;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Projects\Policies\ConnectionsPolicy;

/**
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Edit)]
final readonly class TakeProjectFromAgentCommand extends Command
{
    public function __construct(public string $projectId, public string $agentId) {}
}
