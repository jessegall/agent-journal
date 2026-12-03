<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentJobEvent;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * A delegated job ended with its outcome, which its parent reads.
 */
final readonly class SubagentJobSettled implements AgentActivityUpdate, AgentEvent, SubagentJobEvent
{
    public function __construct(public string $jobId, public string $parentAgentId, public string $childAgentId) {}
}
