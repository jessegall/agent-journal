<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\StopVerificationEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A stop attempt was certified.
 *
 * @deprecated
 */
final readonly class StopVerificationCertified implements SessionEvent, StopVerificationEvent
{
    public function __construct(
        public string $attemptId,
    ) {}
}
