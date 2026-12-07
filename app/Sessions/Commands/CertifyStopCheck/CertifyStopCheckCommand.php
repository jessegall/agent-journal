<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopCheck;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Concerns\TargetsSessionStack;
use App\Bus\Contracts\AgentStackCommand;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\SessionCommand;

/**
 * Certifies the work of a stop whose attempt passed its stop conditions.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(CertifyStopCheckHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CertifyStopCheckCommand extends SessionCommand implements AgentStackCommand
{
    use TargetsSessionStack;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $stopId,
    ) {}

    public function stop(): StopIdentity
    {
        return new StopIdentity($this->agentId, $this->sessionId, $this->stopId);
    }
}
