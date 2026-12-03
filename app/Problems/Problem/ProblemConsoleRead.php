<?php

declare(strict_types=1);

namespace App\Problems\Problem;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorLabels;
use App\Messages\Models\MessageReadEntry;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Data\ProblemConsoleData;
use App\Problems\Data\ProblemRowData;
use App\Problems\Data\ProblemSummaryData;
use App\Problems\Data\ProblemTransitionData;
use App\Problems\Data\ProblemTransitionsData;
use App\Problems\Dtos\ProblemCursor;
use App\Problems\Dtos\ProblemHistoryView;
use App\Problems\Dtos\ProblemPage;
use App\Problems\Dtos\ProblemView;
use App\Problems\Enums\ProblemSection;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Models\Problem;
use App\Problems\Models\ProblemChange;
use App\Support\ActorNames;
use App\Support\BoundedReadBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What the owner reads of the Problems console: the pill's counts, one page of Open or Ignored, one history group,
 * and the changes after a cursor. The owner check runs before any query; totals are SQL counts and the hidden split
 * is an anti-join on the exact fingerprint, so no row is loaded to count it.
 */
final readonly class ProblemConsoleRead
{
    public function __construct(
        private ProblemAccess $access,
        private ProblemConversation $conversation,
        private ActorLabels $labels,
    ) {}

    /**
     * @throws ProblemRefused
     */
    public function summary(ActorReference $owner): ProblemSummaryData
    {
        $this->assertOwner();

        $counts = [
            'errors' => $this->openShownTo($owner)->ofSeverity(ProblemSeverity::Error)->count(),
            'warnings' => $this->openShownTo($owner)->ofSeverity(ProblemSeverity::Warning)->count(),
            'cleared' => Problem::query()->closedAs(ProblemStatus::Cleared)->count(),
            'fixed' => Problem::query()->closedAs(ProblemStatus::Fixed)->count(),
            'ignored' => Problem::query()->active()->hiddenFrom($owner)->count(),
            'transitionSequence' => ProblemChange::resolveLatestSequence(),
        ];

        return ProblemSummaryData::from([
            ...$counts,
            'revision' => hash('sha256', json_encode($counts, JSON_THROW_ON_ERROR)),
            'ownerId' => $owner->actorId(),
        ]);
    }

    /**
     * One page of the Open list, newest first, or of the problems the owner hid.
     *
     * @throws ProblemRefused
     */
    public function console(ActorReference $owner, ProblemView $view): ProblemConsoleData
    {
        $this->assertOwner();
        $rows = Problem::query()->active();
        $rows = $this->rows($view, $rows, $owner);

        if ($view->severity !== null) {
            $rows->ofSeverity($view->severity);
        }

        $rows->newestFirst();

        return $this->page($rows, $view->section, $view->severity, $view->page, $view->readKey, $owner);
    }

    /**
     * One page of a collapsed group: Cleared, Fixed for you today or earlier in the browser's zone, or Ignored.
     *
     * @throws ProblemRefused
     */
    public function history(ActorReference $owner, ProblemHistoryView $view): ProblemConsoleData
    {
        $this->assertOwner();

        if ($view->section === ProblemSection::Ignored) {
            $hidden = Problem::query()->active()->hiddenFrom($owner)->newestFirst();

            return $this->page($hidden, $view->section, null, $view->page, $view->readKey, $owner);
        }

        $status = $view->section === ProblemSection::Fixed ? ProblemStatus::Fixed : ProblemStatus::Cleared;
        $rows = Problem::query()->closedAs($status);

        if ($view->section === ProblemSection::Fixed) {
            $rows->closedSince($view->startOfToday(CarbonImmutable::now()), $view->isOlder);
        }

        return $this->page($rows->latestClosedFirst(), $view->section, null, $view->page, $view->readKey, $owner);
    }

    /**
     * Up to a page of changes strictly after the cursor, oldest first, marking a gap when older ones were pruned.
     *
     * @throws ProblemRefused
     */
    public function transitions(ActorReference $owner, ProblemCursor $cursor): ProblemTransitionsData
    {
        $this->assertOwner();
        $changes = ProblemChange::query()->afterSequence($cursor->after)->limit(ProblemPage::SIZE + 1)->get();
        $shown = $changes->take(ProblemPage::SIZE);
        $oldestKept = (int) ProblemChange::query()->min('sequence');

        return ProblemTransitionsData::from([
            'readKey' => $cursor->readKey,
            'entries' => $shown->map(fn (ProblemChange $change) => ProblemTransitionData::from([
                'sequence' => $change->sequence,
                'problemId' => $change->problem_id,
                'type' => $change->transition,
                'label' => $change->label,
            ]))->values()->all(),
            'nextSequence' => $shown->last()->sequence ?? $cursor->after,
            'hasMore' => $changes->count() > ProblemPage::SIZE,
            'hasRetentionGap' => $cursor->after > 0 && $oldestKept > $cursor->after + 1,
        ]);
    }

    /**
     * @throws ProblemRefused
     */
    private function assertOwner(): void
    {
        if (! $this->access->isOwner()) {
            throw ProblemRefused::unavailable();
        }
    }

    /**
     * @param  Builder<Problem>  $rows
     */
    private function page(
        Builder $rows,
        ProblemSection $section,
        ProblemSeverity|null $severity,
        ProblemPage $page,
        string $readKey,
        ActorReference $owner,
    ): ProblemConsoleData {
        $found = $rows->offset($page->offset)->limit(ProblemPage::SIZE + 1)->get();
        $shown = $found->take(ProblemPage::SIZE)->values();

        return ProblemConsoleData::from([
            'readKey' => $readKey,
            'section' => $section,
            'severity' => $severity,
            'rows' => $this->rowsOf($shown),
            'previous' => $page->previous($owner),
            'next' => $this->next($found, $page, $owner),
        ]);
    }

    /**
     * The rows with what each needs read once for the whole page: which can be fixed now, who they went to and
     * whether that agent read the message.
     *
     * @param  Collection<int, Problem>  $problems
     * @return list<ProblemRowData>
     */
    private function rowsOf(Collection $problems): array
    {
        $recipients = array_values($problems->map(fn (Problem $problem) => $problem->recipient())->filter()->all());
        $names = $this->labels->labelsFor($recipients);
        $messages = $problems->pluck('message_id')->filter()->values()->all();

        $read = $this->read($messages);

        $isHelpAvailable = $this->conversation->isAvailable();

        $rows = $problems->map(fn (Problem $problem) => $this->rowOf($problem, $names, $read, $isHelpAvailable));

        return array_values($rows->all());
    }

    /**
     * @param  Collection<int, Problem>  $found
     */
    private function next(Collection $found, ProblemPage $page, ActorReference $owner): string|null
    {
        if ($found->count() <= ProblemPage::SIZE) {
            return null;
        }

        return $page->next($owner);
    }

    /**
     * @param  array<int, mixed>  $messages
     * @return array<int, non-falsy-string>
     */
    private function read(array $messages): array
    {
        if ($messages === []) {
            return [];
        }

        return MessageReadEntry::query()
            ->ofMessages($messages)
            ->get(['message_id', 'reader_type', 'reader_id'])
            ->map(fn (MessageReadEntry $entry) => "{$entry->message_id}|{$entry->reader_type}|{$entry->reader_id}")
            ->all();
    }

    private function recipient(ActorReference|null $recipient, ActorNames $names): string|null
    {
        if ($recipient === null) {
            return null;
        }

        return $names->nameOf($recipient);
    }

    private function conversationUrl(string|null $inbox): string|null
    {
        if ($inbox === null) {
            return null;
        }

        return $this->conversation->authorizedUrl($inbox);
    }

    /**
     * @param  BoundedReadBuilder<Problem>  $rows
     * @return BoundedReadBuilder<Problem>
     */
    private function rows(ProblemView $view, BoundedReadBuilder $rows, ActorReference $owner): BoundedReadBuilder
    {
        if ($view->section === ProblemSection::Ignored) {
            return $rows->hiddenFrom($owner);
        }

        return $rows->shownTo($owner);
    }

    /**
     * @param  array<int, string>  $read
     */
    private function rowOf(Problem $problem, ActorNames $names, array $read, bool $isHelpAvailable): ProblemRowData
    {
        $observation = $problem->observation;
        $recipient = $problem->recipient();
        $inbox = $problem->inbox_id;

        return ProblemRowData::from([
            'id' => $problem->id,
            'version' => $problem->version,
            'severity' => $observation->severity,
            'status' => $problem->status,
            'source' => $observation->source,
            'since' => $problem->since->utc()->toIso8601ZuluString(),
            'title' => $observation->title,
            'reason' => $observation->reason,
            'advice' => $observation->advice,
            'command' => $observation->command,
            'closedAt' => $problem->closed_at?->utc()->toIso8601ZuluString(),
            'closedReason' => $problem->closed_reason,
            'recipient' => $this->recipient($recipient, $names),
            'conversationUrl' => $this->conversationUrl($inbox),
            'hasHelp' => $isHelpAvailable && $problem->active_key !== null,
            'isRecipientRead' => $recipient !== null && in_array(
                "{$problem->message_id}|{$recipient->actorType()}|{$recipient->actorId()}",
                $read,
                true,
            ),
            'repairResult' => $problem->status === ProblemStatus::Fixed ? $problem->closed_reason : null,
        ]);
    }

    /**
     * @return Builder<Problem>
     */
    private function openShownTo(ActorReference $owner): Builder
    {
        return Problem::query()->active()->open()->shownTo($owner);
    }
}
