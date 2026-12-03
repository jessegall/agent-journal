<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Sessions\Contracts\AgentSessionEvent;

/**
 * A session was handed its skills at its first run, from the generation named, among them the mandatory ones its
 * agent must read whole before its work.
 */
final readonly class SessionSkillsHanded implements AgentSessionEvent, SessionEvent
{
    use DefersUntilCommit;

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
