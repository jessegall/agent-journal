<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Events\ProcessReviewRequested;
use App\Engine\Shell\ProcessSupervisor;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Models\AgentAssignment;

/**
 * Finds the notice for the agent above the one whose process runs long.
 */
final readonly class LongProcessNoticeReader
{
    /**
     * The notice about the process; none after a first review of a short one, and for an agent nobody started.
     *
     * @param  ProcessReviewRequested  $event
     * @return Option<DeliverNotice>
     */
    public function noticeOf(ProcessReviewRequested $event): Option
    {
        if (! $event->isRepeated && $event->activity->minutesRunning < ProcessSupervisor::LONG_MINUTES) {
            return new None();
        }

        $works = AgentAssignment::query()->forUndismissedChildren()->forChildActor($event->actorId);

        return $works->with('child')->option()->flatMap(
            static fn (AgentAssignment $work): Option => InboxSubject::inboxIdOf($work->subject)->map(
                static fn (string $inboxId): DeliverNotice => new DeliverNotice(
                    $work->parent_actor_id,
                    $inboxId,
                    ProcessReviewPrompt::promptToParentOf($event, $work->child->name),
                ),
            ),
        );
    }
}
