<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Navigation\Contracts\AgentActivityUpdate;

/**
 * A delegated job ended with its outcome, which its parent reads.
 */
final readonly class SubagentJobSettled implements AgentActivityUpdate, AgentEvent
{
    public function __construct(public string $jobId, public string $parentAgentId, public string $childAgentId) {}
}
