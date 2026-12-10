<?php

declare(strict_types=1);

namespace App\Sessions\Commands\OpenStopVerification;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Sessions\Dtos\StopIdentity;
use App\Sessions\SessionCommand;

/**
 * Opens the attempt of a stop the session's profile checks; with no stop conditions it passes at once and its
 * work is certified.
 *
 * @extends SessionCommand<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Update)]
final readonly class OpenStopVerificationCommand extends SessionCommand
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
