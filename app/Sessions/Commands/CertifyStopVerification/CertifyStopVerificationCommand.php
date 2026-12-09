<?php

declare(strict_types=1);

namespace App\Sessions\Commands\CertifyStopVerification;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\SessionCommand;

/**
 * Certifies the work of a stop whose attempt passed its stop conditions.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(CertifyStopVerificationHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CertifyStopVerificationCommand extends SessionCommand
{
    public function __construct(
        public string $sessionId,
        public string $stopId,
    ) {}

    public function stop(): StopIdentity
    {
        return new StopIdentity($this->sessionId, $this->stopId);
    }
}
