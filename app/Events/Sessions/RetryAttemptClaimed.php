<?php

declare(strict_types=1);

namespace App\Events\Sessions;

use App\Sessions\Contracts\RetryAttemptEvent;

/**
 * A due retry was claimed to run, by one caller only.
 */
final readonly class RetryAttemptClaimed implements RetryAttemptEvent, SessionEvent
{
    public function __construct(public string $retryAttemptId, public string|null $sessionId) {}
}
