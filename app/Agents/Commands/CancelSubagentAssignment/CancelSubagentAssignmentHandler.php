<?php

declare(strict_types=1);

namespace App\Agents\Commands\CancelSubagentAssignment;

use App\Agents\Exceptions\SubagentAssignmentRefused;
use App\Agents\SubagentDrainService;
use App\Agents\Values\SubagentOutcome;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\SubagentAssignment;
use Carbon\CarbonImmutable;

final readonly class CancelSubagentAssignmentHandler implements CommandHandler
{
    public function __construct(private SubagentDrainService $drain) {}

    /**
     * @throws SubagentAssignmentRefused
     */
    public function handle(CancelSubagentAssignmentCommand $command): void
    {
        $assignment = SubagentAssignment::findLockedById($command->assignmentId);

        if ($assignment->root_agent_id !== $command->agentId) {
            throw SubagentAssignmentRefused::ofAnotherAgent($assignment->id, $command->agentId);
        }

        $assignment->cancel(CarbonImmutable::now());
        $outcome = SubagentOutcome::cancelled('Its owner cancelled the assignment.');
        $this->drain->endOpenOfAssignment($assignment->id, $outcome);
    }
}
