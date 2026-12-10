<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\StopVerificationEvent;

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
