<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Agents\Contracts\SubagentJobEvent;

/**
 * The parent read the result of a job it delegated.
 */
final readonly class SubagentJobAcknowledged implements AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId) {}
}
