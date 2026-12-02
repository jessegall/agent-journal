<?php

declare(strict_types=1);

namespace App\Agents\Commands\CancelSubagentAssignment;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * The owner cancels the root agent's assignment: no new job starts under it, and its open jobs are fenced to be stopped.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CancelSubagentAssignmentCommand extends Command
{
    public function __construct(public string $agentId, public string $assignmentId) {}
}
