<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Navigation\Contracts\AgentActivityUpdate;
use App\Sessions\Contracts\RetryAttemptEvent;

/**
 * A retry was recorded and waits for its time, with the session it belongs to, so the open conversation shows its countdown
 * with no read to find it; no session when the retried work has no runtime.
 */
final readonly class RetryAttemptScheduled implements AgentActivityUpdate, RetryAttemptEvent, SessionEvent
{
    public function __construct(public string $retryAttemptId, public string|null $sessionId) {}
}
