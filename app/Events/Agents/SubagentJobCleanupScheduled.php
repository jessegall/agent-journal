<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Agents\Contracts\SubagentJobEvent;

/**
 * A settled job's child is due to be stopped and cleaned up, or tried again.
 */
final readonly class SubagentJobCleanupScheduled implements AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId) {}
}
