<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseSubagentAssignment;

use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Agents\Models\SubagentAssignment;
use App\Bus\Contracts\CommandHandler;
use Carbon\CarbonImmutable;

final readonly class CloseSubagentAssignmentHandler implements CommandHandler
{
    /**
     * @throws SubagentAssignmentRefused
     */
    public function handle(CloseSubagentAssignmentCommand $command): void
    {
        $assignment = SubagentAssignment::findLockedById($command->assignmentId);

        if ($assignment->root_agent_id !== $command->agentId) {
            throw SubagentAssignmentRefused::ofAnotherAgent($assignment->id, $command->agentId);
        }

        $assignment->close(CarbonImmutable::now());
    }
}
