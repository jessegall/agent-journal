<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Agents\Drivers\Enums\RetryOutcome;
use App\Navigation\Contracts\AgentActivityUpdate;
use App\Sessions\Contracts\RetryAttemptEvent;

/**
 * A retry recorded its outcome, with the session it belongs to, so the open conversation and its technical details read
 * their retry lines again; no session when the retried work has no runtime.
 */
final readonly class RetryAttemptSettled implements AgentActivityUpdate, RetryAttemptEvent, SessionEvent
{
    public function __construct(
        public string $retryAttemptId,
        public RetryOutcome $outcome,
        public string|null $sessionId,
    ) {}
}
