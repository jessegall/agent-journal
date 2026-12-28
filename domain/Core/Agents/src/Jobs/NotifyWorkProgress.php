<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\EventDelivery;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Events\WorkProgressReported;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Agents\States\SilentAgentsState;
use Domain\Core\Agents\Support\WorkProgressReader;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reports journal child agents' progress to their parents' stacks.
 */
#[RunEvery(1)]
final class NotifyWorkProgress implements BusMessage, ShouldQueue
{
    /**
     * Reports each assignment that stopped or fell silent since its parent was last warned of it, and one that finished
     * to a parent that still holds a notice of it. Of any other nothing is due, so the parent's stack is left alone.
     */
    public function handle(
        WorkProgressReader $progress,
        EventDelivery $delivery,
        KnownFrameReader $frames,
        Settings $settings,
    ): void {
        $silentMinutes = $settings->numberOf(SilentAgentsState::SILENT_AFTER_MINUTES);
        $silentSince = CarbonImmutable::now()->subMinutes($silentMinutes);

        $assignments = AgentAssignment::query()
            ->forUndismissedChildren()
            ->forChildrenPossiblyAtWork()
            ->get()
            ->keyBy('child_id');

        $children = $assignments->map(static fn (AgentAssignment $assignment): Agent => $assignment->child)->values();

        $parentIds = $assignments->pluck('parent_actor_id')->unique()->values()->all();
        $warnings = $frames->heldBy(SilentAgentsState::class, $parentIds);

        foreach ($progress->progressOf($children) as $childId => $state) {
            $assignment = $assignments[$childId];
            $warned = Option::fromArraysValue($warnings, $assignment->parent_actor_id);

            $endsNotice = $state->isFinished()
                && $warned->filter(static fn (SilentAgentsState $held): bool => $held->hasNoticeOf($childId))->isDefined();

            $isNews = $state->needsNotice($silentSince)
                && $warned->filter(
                    static fn (SilentAgentsState $held): bool => $held->hasWarnedOf($childId, $state->changedAt),
                )->isEmpty();

            if (! $endsNotice && ! $isNews) {
                continue;
            }

            $child = $assignment->child;

            $event = new WorkProgressReported(
                $assignment->parent_actor_id,
                $child->id,
                $child->actor_id,
                $child->number,
                $assignment->inbox_id,
                $child->name,
                $state->status,
                $state->changedAt,
            );

            $delivery->toActor($event->parentActorId, $event);
        }
    }
}
