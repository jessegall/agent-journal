<?php

declare(strict_types=1);

namespace Domain\Problems\Http;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Inboxes\Contracts\ProblemHandoff;
use App\Messages\Models\MessageReadEntry;
use App\Resolvers\Messages\MessageReadEntryResolver;
use App\Support\ActorNameRegistry;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemConsoleData;
use Domain\Problems\Data\ProblemListItemData;
use Domain\Problems\Data\ProblemSummaryData;
use Domain\Problems\Data\ProblemTransitionsData;
use Domain\Problems\Dtos\ProblemCursor;
use Domain\Problems\Dtos\ProblemHistoryView;
use Domain\Problems\Dtos\ProblemPage;
use Domain\Problems\Dtos\ProblemView;
use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Domain\Problems\Resolvers\ProblemResolver;
use Domain\Problems\Support\ProblemAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * What the owner reads of the problems console: the pill's counts, one page of Open or Ignored, one history group,
 * and the changes after a cursor. The owner check runs before any query; totals are SQL counts and the hidden split
 * is an anti-join on the exact fingerprint, so no row is loaded to count it.
 */
final readonly class ProblemConsoleRead
{
    public function __construct(
        private ProblemAccess $access,
        private ProblemHandoff $handoff,
        private ActorBatchLabelProvider $labels,
        #[Resolver]
        private ProblemChangeResolver $problemChangeResolver,
        #[Resolver]
        private ProblemResolver $problemResolver,
        #[Resolver]
        private MessageReadEntryResolver $messageReadEntryResolver,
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
            'cleared' => $this->problemResolver->countClosedAs(ProblemStatus::Cleared)->resolve(),
            'fixed' => $this->problemResolver->countClosedAs(ProblemStatus::Fixed)->resolve(),
            'ignored' => $this->problemResolver->countHiddenFrom($owner)->resolve(),
            'transitionSequence' => $this->problemChangeResolver->latestSequence()->resolve(),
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
        $items = Problem::query()->active();
        $items = $this->items($view, $items, $owner);

        if ($view->severity !== null) {
            $items->ofSeverity($view->severity);
        }

        $items->newestFirst();

        return $this->page($items, $view->section, $view->severity, $view->page, $owner);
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

            return $this->page($hidden, $view->section, null, $view->page, $owner);
        }

        $status = $view->section === ProblemSection::Fixed ? ProblemStatus::Fixed : ProblemStatus::Cleared;
        $items = Problem::query()->closedAs($status);

        if ($view->section === ProblemSection::Fixed) {
            $items->closedSince($view->startOfToday(CarbonImmutable::now()), $view->isOlder);
        }

        return $this->page($items->latestClosedFirst(), $view->section, null, $view->page, $owner);
    }

    /**
     * Up to a page of changes strictly after the cursor, oldest first, marking a gap when older ones were pruned.
     *
     * @throws ProblemRefused
     */
    public function transitions(ProblemCursor $cursor): ProblemTransitionsData
    {
        $this->assertOwner();
        $pageLimit = ProblemPage::SIZE + 1;
        $changes = $this->problemChangeResolver->afterSequence($cursor->after, $pageLimit)->many()->resolve();
        $shown = $changes->take(ProblemPage::SIZE);
        $oldestKept = $this->problemChangeResolver->oldestSequence()->resolve();

        return ProblemTransitionsData::from([
            'entries' => $shown->values()->all(),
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
     * @param  Builder<Problem>  $items
     */
    private function page(
        Builder $items,
        ProblemSection $section,
        ProblemSeverity|null $severity,
        ProblemPage $page,
        ActorReference $owner,
    ): ProblemConsoleData {
        $found = $items->withHandoffMessage()->offset($page->offset)->limit(ProblemPage::SIZE + 1)->get();
        $shown = $found->take(ProblemPage::SIZE)->values();

        return ProblemConsoleData::from([
            'section' => $section,
            'severity' => $severity,
            'items' => $this->itemsOf($shown),
            'previous' => $page->previous($owner),
            'next' => $this->next($found, $page, $owner),
        ]);
    }

    /**
     * The rows with what each needs read once for the whole page: which can be fixed now, who they went to and
     * whether that agent read the message.
     *
     * @param  Collection<int, Problem>  $problems
     * @return list<ProblemListItemData>
     */
    private function itemsOf(Collection $problems): array
    {
        $recipients = array_values($problems->map(fn (Problem $problem) => $problem->recipient())->filter()->all());
        $names = $this->labels->labelsFor($recipients);
        $messages = $problems->pluck('handoff_message')->filter()->values()->all();

        $read = $this->read($messages);

        $isHelpAvailable = $this->handoff->isAvailable();

        $items = $problems->map(fn (Problem $problem) => $this->itemOf($problem, $names, $read, $isHelpAvailable));

        return array_values($items->all());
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

        $messageIds = array_values(array_map(strval(...), $messages));
        $entries = $this->messageReadEntryResolver->readersOfMessages($messageIds)->many()->resolve();

        return $entries
            ->map(fn (MessageReadEntry $entry) => "{$entry->message_id}|{$entry->reader_type}|{$entry->reader_id}")
            ->all();
    }

    private function recipient(ActorReference|null $recipient, ActorNameRegistry $names): string|null
    {
        if ($recipient === null) {
            return null;
        }

        return $names->nameOf($recipient);
    }

    private function handoffUrl(string|null $inbox): string|null
    {
        if ($inbox === null) {
            return null;
        }

        return $this->handoff->authorizedUrl($inbox);
    }

    /**
     * @param  JournalBuilder<Problem>  $items
     * @return JournalBuilder<Problem>
     */
    private function items(ProblemView $view, JournalBuilder $items, ActorReference $owner): JournalBuilder
    {
        if ($view->section === ProblemSection::Ignored) {
            return $items->hiddenFrom($owner);
        }

        return $items->shownTo($owner);
    }

    /**
     * @param  array<int, string>  $read
     */
    private function itemOf(
        Problem $problem,
        ActorNameRegistry $names,
        array $read,
        bool $isHelpAvailable,
    ): ProblemListItemData {
        $problemResource = $problem->asResource();

        $observation = $problem->observation;
        $recipient = $problem->recipient();
        $inbox = $problemResource->inboxId;

        return ProblemListItemData::from([
            'id' => $problemResource->id,
            'version' => $problemResource->version,
            'severity' => $observation->severity,
            'status' => $problemResource->status,
            'source' => $observation->source,
            'since' => $problemResource->since->utc()->toIso8601ZuluString(),
            'title' => $observation->title,
            'reason' => $observation->reason,
            'advice' => $observation->advice,
            'command' => $observation->command,
            'closedAt' => $problemResource->closedAt?->utc()->toIso8601ZuluString(),
            'closedReason' => $problemResource->closedReason,
            'recipient' => $this->recipient($recipient, $names),
            'handoffUrl' => $this->handoffUrl($inbox),
            'hasHelp' => $isHelpAvailable && $problemResource->activeKey !== null,
            'isRecipientRead' => $recipient !== null && in_array(
                "{$problem->handoff_message}|{$recipient->actorType()}|{$recipient->actorId()}",
                $read,
                true,
            ),
            'repairResult' => $problemResource->status === ProblemStatus::Fixed ? $problemResource->closedReason : null,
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
