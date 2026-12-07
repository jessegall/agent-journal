<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner stops a running agent: its current run stops and its session ends.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(StopAgentHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class StopAgentCommand extends AgentCommand
{
    public function __construct(public string $agentId) {}
}
