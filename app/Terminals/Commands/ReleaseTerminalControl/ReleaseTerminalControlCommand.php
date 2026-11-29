<?php

declare(strict_types=1);

namespace App\Terminals\Commands\ReleaseTerminalControl;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;

/**
 * A writer gives the input of an agent's terminal back; the host revokes the grant.
 *
 * @extends Command<string>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Read)]
final readonly class ReleaseTerminalControlCommand extends Command
{
    public function __construct(
        public string $agentId,
        public string $grantId,
    ) {}
}
