<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentAssignmentEvent;

/**
 * The owner cancelled an assignment: no job starts under it, and its open jobs are to be stopped.
 */
final readonly class SubagentAssignmentCancelled implements AgentEvent, SubagentAssignmentEvent
{
    public function __construct(public string $assignmentId, public string $rootAgentId) {}
}
