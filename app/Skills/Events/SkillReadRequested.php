<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Skills\Contracts\SkillSessionEvent;

/**
 * A session's agent was asked to read these skills whole, under the ask's own id and the moment it was asked, so each
 * ask needs a read of its own made after it.
 */
final readonly class SkillReadRequested implements SkillEvent, SkillSessionEvent
{
    use DefersUntilCommit;

    /**
     * @param  list<string>  $skillKeys
     */
    public function __construct(
        public string $sessionId,
        public array $skillKeys,
        public string $requestId,
        public int $requestedAtMicroseconds,
    ) {}
}
