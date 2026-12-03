<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\SubagentAssignmentEvent;

/**
 * The owner's assignment to a root agent closed: no job starts under it any more.
 */
final readonly class SubagentAssignmentClosed implements AgentEvent, SubagentAssignmentEvent
{
    public function __construct(public string $assignmentId, public string $rootAgentId) {}
}
