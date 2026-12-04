<?php

declare(strict_types=1);

namespace App\Bus\Concerns;

use App\Bus\Contracts\AgentStackCommand;
use App\States\Data\StackTarget;

/**
 * A command that names its agent and session works on that session's stack.
 *
 * @property-read string $agentId
 * @property-read string $sessionId
 *
 * @phpstan-require-implements AgentStackCommand
 */
trait TargetsSessionStack
{
    /**
     * The agent stack the command works on.
     */
    public function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }
}
