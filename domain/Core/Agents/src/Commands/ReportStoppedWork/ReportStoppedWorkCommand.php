<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\ReportStoppedWork;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Resources\AgentAssignmentResource;

/**
 * Tells the parent of a child agent why its work stopped, in the child agent's name: once for a run, and not after the
 * child agent reported itself.
 *
 * @extends Command<AgentAssignmentResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReportStoppedWorkCommand extends Command
{
    /**
     * @param  string  $assignmentId
     * @param  string  $runId
     * @param  string  $report
     * @param  bool  $isInTurn  whether the run broke off in a turn, so what the child agent wrote before is not its report
     */
    public function __construct(
        #[Target(AgentAssignment::class)]
        public string $assignmentId,
        public string $runId,
        public string $report,
        public bool $isInTurn,
    ) {}
}
