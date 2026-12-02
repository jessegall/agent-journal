<?php

declare(strict_types=1);

namespace App\Agents\Commands\ChangeAgentEffort;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * The owner runs the agent's session at another effort from its next run on.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class ChangeAgentEffortCommand extends Command
{
    public function __construct(public string $agentId, public string $sessionId, public string $effort) {}
}
