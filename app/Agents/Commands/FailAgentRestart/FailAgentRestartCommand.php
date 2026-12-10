<?php

declare(strict_types=1);

namespace App\Agents\Commands\FailAgentRestart;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The restart cannot be applied, for the reason given.
 *
 * @extends AgentCommand<bool>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class FailAgentRestartCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $restartId, public string $reason) {}
}
