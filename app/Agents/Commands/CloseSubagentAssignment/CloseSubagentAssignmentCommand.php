<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseSubagentAssignment;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Support\Command;

/**
 * The owner closes the root agent's assignment: no new job starts under it, and the jobs already open finish.
 *
 * @extends Command<null>
 */
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CloseSubagentAssignmentCommand extends Command
{
    public function __construct(public string $agentId, public string $assignmentId) {}
}
