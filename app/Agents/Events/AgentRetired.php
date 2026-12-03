<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * An agent was retired for good: it takes no further job and resumes no session.
 */
final readonly class AgentRetired implements AgentEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $agentId,
    ) {}
}
