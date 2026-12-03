<?php

declare(strict_types=1);

namespace App\Sessions\Commands\HoldStop;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\AgentStackCommand;
use App\States\Data\StackTarget;
use App\Support\Command;

/**
 * Holds the session from new work after its stop kept failing the same way: the hold is named by the attempt that
 * held it.
 *
 * @extends Command<void>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class HoldStopCommand extends Command implements AgentStackCommand
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $holdId,
    ) {}

    public function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
