<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\QueryLimit;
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
use Illuminate\Database\Eloquent\Collection;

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

        $atWork = AgentAssignment::query()->forUndismissedChildren()->forChildrenPossiblyAtWork();

        // In the order of their ids: asked without one, the database reads every agent there is.
        foreach ($atWork->lazyById(QueryLimit::RECORD_LIMIT)->chunk(QueryLimit::RECORD_LIMIT) as $part) {
            $assignments = new Collection($part->all())->keyBy('child_id');

            $this->reportAmong($assignments, $silentSince, $progress, $delivery, $frames);
        }
    }

    /**
     * Reports those of the assignments of which something is due.
     *
     * @param  Collection<string, AgentAssignment>  $assignments  by the id of the child
     * @param  CarbonImmutable  $silentSince
     * @param  WorkProgressReader  $progress
     * @param  EventDelivery  $delivery
     * @param  KnownFrameReader  $frames
     */
    private function reportAmong(
        Collection $assignments,
        CarbonImmutable $silentSince,
        WorkProgressReader $progress,
        EventDelivery $delivery,
        KnownFrameReader $frames,
    ): void {
        $children = $assignments->map(static fn (AgentAssignment $assignment): Agent => $assignment->child)->values();

        $parentIds = $assignments->pluck('parent_actor_id')->unique()->values()->all();
        $warnings = $frames->heldBy(SilentAgentsState::class, $parentIds);

        foreach ($progress->progressOf($children) as $childId => $state) {
            $assignment = $assignments[$childId];
            $warned = Option::fromArraysValue($warnings, $assignment->parent_actor_id);

            $wasWarned = $warned->filter(static fn (SilentAgentsState $held): bool => $held->hasNoticeOf($childId));
            $endsNotice = $state->isFinished() && $wasWarned->isDefined();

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
