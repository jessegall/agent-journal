<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\CertifyStopVerification;

use App\Deprecated\Sessions\Dtos\StopIdentity;
use App\Deprecated\Sessions\SessionCommand;

/**
 * Certifies the work of a stop whose attempt passed its stop conditions. Only a session's profile state, opening a
 * stop that waits on nothing and the passed-stops sweep run it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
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
