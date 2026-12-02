<?php

declare(strict_types=1);

namespace App\Events\Agents;

/**
 * The owner cancelled an assignment: no job starts under it, and its open jobs are to be stopped.
 */
final readonly class SubagentAssignmentCancelled implements AgentEvent
{
    public function __construct(public string $assignmentId, public string $rootAgentId) {}
}
