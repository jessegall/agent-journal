<?php

declare(strict_types=1);

namespace App\Events\Agents;

use App\Agents\Contracts\SubagentAssignmentEvent;

/**
 * A delegated job was charged to its owner's assignment, so one brief fewer is left.
 */
final readonly class SubagentBriefCharged implements AgentEvent, SubagentAssignmentEvent
{
    public function __construct(public string $assignmentId, public string $rootAgentId) {}
}
