<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\Enums\WorkStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Closes a child agent's work once its report is there and the child agent has stopped.
 */
final readonly class FinishedWorkCloser
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private WorkProgressReader $progress,
    ) {}

    /**
     * Closes the assignment's latest work period when it has finished.
     */
    public function close(AgentAssignment $work): void
    {
        if (! $this->isFinished($work)) {
            return;
        }

        $subject = InboxSubject::of($work->inbox_id);
        $run = $this->runs->findFirst(DriverRunFilters::byActors($work->child_actor_id)->forSubjects($subject));

        foreach ($run->flatMap(static fn (DriverRunContract $newest): Option => $newest->workScopeId) as $workScopeId) {
            $this->commands->dispatch(new CloseWorkScopeCommand($workScopeId));
        }
    }

    /**
     * Whether the child agent reported on the work and neither works nor waits any more.
     */
    private function isFinished(AgentAssignment $work): bool
    {
        // Only a report ends the work, so how far a child without one is does not have to be worked out.
        if ($work->result()->isEmpty()) {
            return false;
        }

        $children = $work->child()->get();
        $progress = $this->progress->progressOf($children);

        return Option::fromArraysValue($progress, $work->child_id)
            ->filter(static fn (WorkProgress $found): bool => $found->status->is(WorkStatus::Finished))
            ->isDefined();
    }
}
