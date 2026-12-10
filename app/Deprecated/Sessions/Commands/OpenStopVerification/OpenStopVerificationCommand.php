<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\OpenStopVerification;

use App\Deprecated\Sessions\Dtos\StopIdentity;
use App\Deprecated\Sessions\SessionCommand;

/**
 * Opens the attempt of a stop the session's profile checks; with no stop conditions it passes at once and its
 * work is certified.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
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
