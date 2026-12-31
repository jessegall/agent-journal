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

        return $works->with('child')->option()->flatMap(self::noticeTo(?, $event));
    }

    /**
     * The notice to the parent of the work, when its subject stands in an inbox.
     *
     * @param  AgentAssignment  $work
     * @param  ProcessReviewRequested  $event
     * @return Option<DeliverNotice>
     */
    private static function noticeTo(AgentAssignment $work, ProcessReviewRequested $event): Option
    {
        return InboxSubject::inboxIdOf($work->subject)->map(self::noticeIn(?, $work, $event));
    }

    /**
     * The notice in the inbox that asks the parent to look at the process.
     */
    private static function noticeIn(
        string $inboxId,
        AgentAssignment $work,
        ProcessReviewRequested $event,
    ): DeliverNotice
    {
        return new DeliverNotice(
            $work->parent_actor_id,
            $inboxId,
            ProcessReviewPrompt::promptToParentOf($event, $work->child->name),
        );
    }
}
