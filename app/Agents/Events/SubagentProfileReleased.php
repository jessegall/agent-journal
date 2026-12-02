<?php

declare(strict_types=1);

namespace App\Agents\Events;

/**
 * A profile that runs one at a time was let go by the delegated job that held it, so the next job may take it.
 */
final readonly class SubagentProfileReleased implements AgentEvent
{
    public function __construct(public string $profileKey, public string $jobId) {}
}
