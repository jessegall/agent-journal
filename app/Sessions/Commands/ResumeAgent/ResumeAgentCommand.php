<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ResumeAgent;

use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Bus\Contracts\AgentStackCommand;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;
use App\Values\StackTarget;

/**
 * A user releases the hold they read on an agent's runtime: an interrupt or a call for attention, never a hold the
 * driver itself shows.
 *
 * @extends Command<void>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class ResumeAgentCommand extends Command implements AgentStackCommand
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public PauseReason $expectedHold,
        public string $reason,
    ) {}

    public function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
