<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\SessionFact;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session's kept driver moved on: a generation started, became ready, took or finished a turn, or stopped.
 *
 * @deprecated
 */
final readonly class SessionDriverRecorded implements SessionEvent, SessionFact
{
    public function __construct(
        public string $sessionId,
        public string $generation,
        public DriverLifecycle $lifecycle,
    ) {}
}
