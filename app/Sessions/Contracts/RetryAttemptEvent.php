<?php

declare(strict_types=1);

namespace App\Sessions\Contracts;

use App\Contracts\Events\Event;

/**
 * A step of a retry of a failed driver request: scheduled, claimed or settled.
 */
interface RetryAttemptEvent extends Event
{
    public string $retryAttemptId { get; }

    public string|null $sessionId { get; }
}
