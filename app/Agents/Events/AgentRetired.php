<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * An agent was retired for good: it takes no further job and resumes no session.
 *
 * @deprecated
 */
final readonly class AgentRetired implements AgentEvent
{
    public function __construct(
        public string $agentId,
    ) {}
}
