<?php

declare(strict_types=1);

namespace App\Problems;

use App\Actors\Contracts\ActorLabels;
use App\Models\Messages\MessageReadEntry;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemAutoFix;
use App\Models\Problems\ProblemChange;
use App\Problems\Contracts\ProblemConversation;
use App\Problems\Data\ProblemConsoleData;
use App\Problems\Data\ProblemRowData;
use App\Problems\Data\ProblemSummaryData;
use App\Problems\Data\ProblemTransitionData;
use App\Problems\Data\ProblemTransitionsData;
use App\Problems\Enums\ProblemSection;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemCursor;
use App\Problems\Values\ProblemHistoryView;
use App\Problems\Values\ProblemPage;
use App\Problems\Values\ProblemView;
use App\Settings\Contracts\SettingsResolver;
use App\Settings\CoreSettings;
use App\Support\ActorReference;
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
    private const string UNAVAILABLE_FIX = 'Fix is unavailable while the host runs work, waits on an upgrade or cannot '
        .'reach the journal.';

    public function __construct(
        private ProblemAccess $access,
        private SettingsResolver $settings,
        private CoreSettings $core,
        private ProblemConversation $conversation,
        private ActorLabels $labels,
    ) {}

    /**
     * @throws ProblemRefused
     */
    public function summary(ActorReference $owner): ProblemSummaryData
    {
        $this->assertOwner();
        $open = fn () => Problem::query()->active()->where('status', ProblemStatus::Open->value)->shownTo($owner);
        $snapshot = $this->settings->snapshot($this->core);

        $counts = [
            'errors' => $open()->ofSeverity(ProblemSeverity::Error)->count(),
            'warnings' => $open()->ofSeverity(ProblemSeverity::Warning)->count(),
            'fixable' => $open()->openOfType(ProblemType::HostRelease)->onIdleHost()->count(),
            'fixing' => Problem::query()->active()->inRepair()->count(),
            'cleared' => Problem::query()->closedAs(ProblemStatus::Cleared)->count(),
            'fixed' => Problem::query()->closedAs(ProblemStatus::Fixed)->count(),
            'ignored' => Problem::query()->active()->hiddenFrom($owner)->count(),
            'autoFix' => $snapshot->boolean($this->core->fixKnownProblems),
            'settingsRevision' => $snapshot->revision,
            'transitionSequence' => ProblemChange::latestSequence(),
            'ruleCount' => ProblemAutoFix::query()->byActor($owner)->count(),
        ];

        return ProblemSummaryData::from([
            ...$counts,
            'fixingLabel' => $this->fixingLabel($counts['fixing']),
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
        $rows = $view->section === ProblemSection::Ignored ? $rows->hiddenFrom($owner) : $rows->shownTo($owner);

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
            'retentionGap' => $cursor->after > 0 && $oldestKept > $cursor->after + 1,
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
            'next' => $found->count() > ProblemPage::SIZE ? $page->next($owner) : null,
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
        $ids = $problems->pluck('id')->all();
        $fixable = $ids === [] ? [] : Problem::query()->whereIn('id', $ids)->onIdleHost()->pluck('id')->all();
        $recipients = array_values($problems->map(fn (Problem $problem) => $problem->recipient())->filter()->all());
        $names = $this->labels->labelsFor($recipients);
        $messages = $problems->pluck('message_id')->filter()->values()->all();

        $read = $messages === [] ? [] : MessageReadEntry::query()
            ->whereIn('message_id', $messages)
            ->get(['message_id', 'reader_type', 'reader_id'])
            ->map(fn (MessageReadEntry $entry) => "{$entry->message_id}|{$entry->reader_type}|{$entry->reader_id}")
            ->all();

        $isHelpAvailable = $this->conversation->isAvailable();

        $row = function (Problem $problem) use ($fixable, $names, $read, $isHelpAvailable): ProblemRowData {
            $observation = $problem->observation;
            $isRelease = $observation->subject->type === ProblemType::HostRelease && $problem->isOpen();
            $canFix = $isRelease && in_array($problem->id, $fixable, true) && $observation->targetRelease !== null;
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
                'remedy' => $canFix ? "Upgrade the host to release {$observation->targetRelease}" : null,
                'unavailableReason' => $isRelease && ! $canFix ? self::UNAVAILABLE_FIX : null,
                'repairFailure' => $problem->repair_failure,
                'closedAt' => $problem->closed_at?->utc()->toIso8601ZuluString(),
                'closedReason' => $problem->closed_reason,
                'recipient' => $recipient === null ? null : $names->nameOf($recipient),
                'chatUrl' => $inbox === null ? null : $this->conversation->authorizedUrl($inbox),
                'hostsUrl' => null,
                'helpAvailable' => $isHelpAvailable && $problem->active_key !== null,
                'recipientRead' => $recipient !== null && in_array(
                    "{$problem->message_id}|{$recipient->actorType()}|{$recipient->actorId()}",
                    $read,
                    true,
                ),
                'repairAction' => $problem->repair_release === null
                    ? null
                    : "Upgraded the host to release {$problem->repair_release}",
                'repairTrigger' => $problem->repair_trigger?->value,
                'repairResult' => $problem->status === ProblemStatus::Fixed ? $problem->closed_reason : null,
            ]);
        };

        return array_values($problems->map($row)->all());
    }

    /**
     * The pill's words while repairs wait: the oldest one's source, and how many more.
     */
    private function fixingLabel(int $fixing): string|null
    {
        if ($fixing === 0) {
            return null;
        }

        $oldest = Problem::query()->active()->inRepair()->orderBy('since')->orderBy('id')->first();
        $name = preg_replace('/^Host /', '', (string) $oldest?->observation->source);
        $more = $fixing > 1 ? ' and '.($fixing - 1).' more' : '';

        return "Fixing {$name}…{$more}";
    }
}
