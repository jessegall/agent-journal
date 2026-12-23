<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use Domain\Core\Agents\Events\SubagentProgressReported;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reports journal subagents' progress to their parents' stacks.
 */
#[RunEvery(1)]
final class NotifySubagentProgress implements BusMessage, ShouldQueue
{
    /**
     * Checks each assignment that is not over for a change in work or a period of inactivity.
     */
    public function handle(SubagentProgressReader $progress, CommandBus $commands): void
    {
        $assignments = AgentAssignment::query()
            ->forUndismissedChildren()
            ->forChildrenPossiblyAtWork()
            ->get()
            ->keyBy('child_id');

        $children = $assignments->map(static fn (AgentAssignment $assignment): Agent => $assignment->child)->values();

        foreach ($progress->progressOf($children) as $childId => $state) {
            $assignment = $assignments[$childId];
            $child = $assignment->child;

            $event = new SubagentProgressReported(
                $assignment->parent_actor_id,
                $child->id,
                $child->actor_id,
                $child->number,
                $assignment->inbox_id,
                $child->name,
                $state->status,
                $state->changedAt,
            );

            $commands->dispatch(new ListenEventCommand($event->parentActorId, $event));
        }
    }
}
