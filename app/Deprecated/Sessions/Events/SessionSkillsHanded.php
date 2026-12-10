<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\Sessions\Contracts\AgentSessionEvent;
use App\Deprecated\Sessions\Events\SessionEvent;

/**
 * A session was handed its skills at its first run, from the generation named, among them the mandatory ones its
 * agent must read whole before its work.
 *
 * @deprecated
 */
final readonly class SessionSkillsHanded implements AgentSessionEvent, SessionEvent
{
    /**
     * @param  list<string>  $keys
     * @param  list<string>  $mandatoryKeys
     */
    public function __construct(
        public string $sessionId,
        public string $generationId,
        public array $keys,
        public array $mandatoryKeys,
    ) {}
}
