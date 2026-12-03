<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session was handed its skills at its first run, from the generation named.
 */
final readonly class SessionSkillsHanded implements AgentSessionEvent, SessionEvent
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(
        public string $sessionId,
        public string $generationId,
        public array $keys,
    ) {}
}
