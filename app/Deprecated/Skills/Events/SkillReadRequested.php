<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Skills\Contracts\SkillSessionEvent;
use App\Deprecated\Skills\Events\SkillEvent;

/**
 * A session's agent was asked to read these skills whole, under the ask's own id and the moment it was asked, so each
 * ask needs a read of its own made after it.
 *
 * @deprecated
 */
final readonly class SkillReadRequested implements SkillEvent, SkillSessionEvent
{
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
