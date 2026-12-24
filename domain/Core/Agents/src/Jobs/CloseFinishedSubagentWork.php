<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\FinishedWorkCloser;

/**
 * Checks if a subagent's recorded words complete a period of work.
 */
final readonly class CloseFinishedSubagentWork implements Job
{
    public function __construct(public string $agentId) {}

    /**
     * Closes the assignment if it has finished.
     */
    public function handle(FinishedWorkCloser $work): void
    {
        foreach (AgentAssignment::query()->forChildren([$this->agentId])->option() as $assignment) {
            $work->close($assignment);
        }
    }
}
