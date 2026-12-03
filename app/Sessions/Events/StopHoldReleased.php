<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\SessionFact;

/**
 * The owner released one exact hold of a session: only the hold of that id ends, so a release of an earlier hold
 * never clears a newer one.
 */
final readonly class StopHoldReleased implements SessionEvent, SessionFact
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $holdId,
    ) {}
}
