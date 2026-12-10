<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The owner stops a running agent: its current run stops and its session ends.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class StopAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
