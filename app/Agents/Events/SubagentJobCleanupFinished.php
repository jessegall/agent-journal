<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentJobEvent;

/**
 * A settled job's child was stopped and cleaned up.
 */
final readonly class SubagentJobCleanupFinished implements AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId) {}
}
