<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Contracts\AgentStackCommand;
use App\Sessions\Data\StopIdentity;
use App\States\Data\StackTarget;
use App\Support\Command;

/**
 * Certifies the work of a stop whose attempt passed its stop conditions.
 *
 * @extends Command<void>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CertifyStopCheckCommand extends Command implements AgentStackCommand
{
    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $stopId,
    ) {}

    public function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }

    public function stop(): StopIdentity
    {
        return new StopIdentity($this->agentId, $this->sessionId, $this->stopId);
    }
}
