<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentJobEvent;

/**
 * A delegated job's child session is due to start, or to be tried again.
 */
final readonly class SubagentJobSessionStartScheduled implements AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId) {}
}
