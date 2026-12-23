<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Commands\ListenEvent\ListenEventCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Events\SubagentProgressReported;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\SubagentNoticeState;
use Domain\Core\Agents\Support\SubagentProgressReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reports journal subagents' progress to their parents' stacks.
 */
#[RunEvery(1)]
final class NotifySubagentProgress implements BusMessage, ShouldQueue
{
    /**
     * Reports each assignment that stopped or fell silent, and one that finished to a parent that still holds a notice.
     * Of any other nothing is due, so the parent's stack is left alone.
     */
    public function handle(
        SubagentProgressReader $progress,
        CommandBus $commands,
        KnownFrameReader $frames,
        Settings $settings,
    ): void {
        $silentMinutes = $settings->numberOf(SubagentNoticeState::SILENT_AFTER_MINUTES);
        $silentSince = CarbonImmutable::now()->subMinutes($silentMinutes);

        $assignments = AgentAssignment::query()
            ->forUndismissedChildren()
            ->forChildrenPossiblyAtWork()
            ->get()
            ->keyBy('child_id');

        $children = $assignments->map(static fn (AgentAssignment $assignment): Agent => $assignment->child)->values();

        $parentIds = $assignments->pluck('parent_actor_id')->unique()->values()->all();
        $noticeHolders = $frames->holdersOf(SubagentNoticeState::class, $parentIds);

        foreach ($progress->progressOf($children) as $childId => $state) {
            $assignment = $assignments[$childId];
            $endsNotice = $state->isFinished() && in_array($assignment->parent_actor_id, $noticeHolders, true);

            if (! $endsNotice && ! $state->needsNotice($silentSince)) {
                continue;
            }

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
