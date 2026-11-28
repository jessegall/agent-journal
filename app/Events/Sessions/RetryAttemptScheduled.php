<?php

declare(strict_types=1);

namespace App\Events\Sessions;

/**
 * A retry was recorded and waits for its time, with the session it belongs to, so a refresh needs no read to find it;
 * no session when the retried work has no runtime.
 */
final readonly class RetryAttemptScheduled implements SessionEvent
{
    public function __construct(public string $retryAttemptId, public string|null $sessionId) {}
}
