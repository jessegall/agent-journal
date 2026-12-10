<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Contracts\StopVerificationEvent;
use App\Deprecated\Sessions\Enums\StopVerificationStatus;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A stop attempt was settled in the state given; its outcome is the same for two attempts that settled alike, with
 * the same failures under the same policy and workspace generation.
 *
 * @deprecated
 */
final readonly class StopVerificationSettled implements SessionEvent, SessionFact, StopVerificationEvent
{
    public function __construct(
        public string $attemptId,
        public string $sessionId,
        public StopVerificationStatus $status,
        public string $outcome,
    ) {}
}
