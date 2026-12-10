<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\SessionFact;
use App\Sessions\Enums\DriverLifecycle;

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
