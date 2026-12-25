<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Engine\Sessions\Commands\CloseWorkScope\CloseWorkScopeCommand;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Dto\SubagentProgress;
use Domain\Core\Agents\Enums\SubagentStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Closes a subagent's work once its report is there and the subagent has stopped.
 */
final readonly class FinishedWorkCloser
{
    public function __construct(
        private CommandBus $commands,
        private DriverRunStore $runs,
        private SubagentProgressReader $progress,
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
     * Whether the subagent reported on the work and neither works nor waits any more.
     */
    private function isFinished(AgentAssignment $work): bool
    {
        $children = $work->child()->get();
        $progress = $this->progress->progressOf($children);

        return Option::fromArraysValue($progress, $work->child_id)
            ->filter(static fn (SubagentProgress $found): bool => $found->status->is(SubagentStatus::Finished))
            ->isDefined();
    }
}
