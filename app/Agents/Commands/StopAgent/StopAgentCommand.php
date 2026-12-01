<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentPolicy;
use App\Support\Command;

/**
 * The owner stops a running agent: its current run stops and its session ends.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class StopAgentCommand extends Command
{
    public function __construct(public string $agentId) {}
}
