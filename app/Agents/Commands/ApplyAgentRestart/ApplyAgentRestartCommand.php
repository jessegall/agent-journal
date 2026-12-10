<?php

declare(strict_types=1);

namespace App\Agents\Commands\ApplyAgentRestart;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;

/**
 * The restart's turn ended, or none ran: the session takes the new settings and an interrupted agent is woken on them.
 *
 * @extends AgentCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class ApplyAgentRestartCommand extends AgentCommand
{
    public function __construct(public string $agentId, public string $restartId) {}
}
