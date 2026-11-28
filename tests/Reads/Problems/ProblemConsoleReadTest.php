<?php

declare(strict_types=1);

namespace Tests\Reads\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Models\Problems\Problem;
use App\Models\Problems\ProblemChange;
use App\Models\Problems\ProblemIgnore;
use App\Problems\Enums\ProblemReason;
use App\Problems\Enums\ProblemSection;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\ProblemConsoleRead;
use App\Problems\Values\ProblemCursor;
use App\Problems\Values\ProblemHistoryView;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemTransition;
use App\Problems\Values\ProblemView;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner reads the console by SQL counts and stable pages: open errors and warnings apart from hidden ones, the
 * history groups, 25 rows a page with the id breaking ties, cursors bound to their list, the changes after a cursor
 * with a gap when older ones were pruned, and nothing at all for anyone else (stories 'An owner opens a journal with
 * many problems', 'An owner filters a crowded console', 'An operator looks up yesterday's recovery').
 */
#[TestsRead(ProblemConsoleRead::class)]
final class ProblemConsoleReadTest extends TestCase
{
    use RefreshHookDatabase;

    private ActorReference $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->owner = $this->app->make(JournalAdmission::class)->owner();
    }

    public function test_the_summary_counts_open_hidden_and_history_apart(): void
    {
        $this->problem('web', ProblemSeverity::Error);
        $this->problem('queue', ProblemSeverity::Warning);
        $hidden = $this->problem('reverb', ProblemSeverity::Error);
        ProblemIgnore::create($hidden, $this->owner);
        $this->problem('share', ProblemSeverity::Error)->close(ProblemStatus::Cleared, 'back', CarbonImmutable::now());
        $this->problem('ticker', ProblemSeverity::Error)->close(ProblemStatus::Fixed, 'fixed', CarbonImmutable::now());

        $summary = $this->read()->summary($this->owner);

        $this->assertSame(
            [1, 1, 1, 1, 1, 0, true, $this->owner->actorId()],
            [
                $summary->errors, $summary->warnings, $summary->ignored, $summary->cleared, $summary->fixed,
                $summary->fixing, $summary->autoFix, $summary->ownerId,
            ],
        );
    }

    public function test_open_is_filtered_by_severity_and_hidden_rows_are_their_own_list(): void
    {
        $this->problem('web', ProblemSeverity::Error);
        $this->problem('queue', ProblemSeverity::Warning);
        ProblemIgnore::create($this->problem('reverb', ProblemSeverity::Error), $this->owner);

        $errors = $this->read()->console($this->owner, $this->problemViewOf(['problemSeverity' => 'error']));
        $ignored = $this->read()->console($this->owner, $this->problemViewOf(['problemSection' => 'ignored']));

        $this->assertSame(['Installation · web'], array_map(fn ($row) => $row->source, $errors->rows));
        $this->assertSame(ProblemSection::Ignored, $ignored->section);
        $this->assertSame(['Installation · reverb'], array_map(fn ($row) => $row->source, $ignored->rows));
    }

    public function test_pages_hold_25_rows_newest_first_and_a_cursor_is_bound_to_its_list(): void
    {
        foreach (range(1, 26) as $number) {
            $this->problem("service-{$number}", ProblemSeverity::Error, CarbonImmutable::parse('2026-11-28 15:00:00'));
        }

        $first = $this->read()->console($this->owner, $this->problemViewOf([]));
        $second = $this->read()->console($this->owner, $this->problemViewOf(['problemCursor' => $first->next]));
        $elsewhere = $this->read()->console(
            $this->owner,
            $this->problemViewOf(['problemSection' => 'ignored', 'problemCursor' => $first->next]),
        );
        $ids = array_map(fn ($row) => $row->id, [...$first->rows, ...$second->rows]);

        $this->assertSame([25, 1, null], [count($first->rows), count($second->rows), $second->next]);
        $this->assertSame(array_values(array_unique($ids)), $ids);
        $this->assertSame(array_reverse(Problem::query()->active()->orderBy('id')->pluck('id')->all()), $ids);
        $this->assertNull($elsewhere->previous);
    }

    public function test_fixed_for_you_splits_today_from_earlier_fixes_in_the_browsers_zone(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 12:00:00');
        $this->journal->travelTo($now);
        $this->problem('web', ProblemSeverity::Error)->close(ProblemStatus::Fixed, 'today', $now->subHour());
        $this->problem('queue', ProblemSeverity::Error)->close(ProblemStatus::Fixed, 'earlier', $now->subDay());

        $today = $this->read()->history($this->owner, $this->history(['historySection' => 'fixed']));
        $older = $this->read()->history(
            $this->owner,
            $this->history(['historySection' => 'fixed', 'historyOlder' => '1', 'historyZone' => 'Europe/Amsterdam']),
        );

        $this->assertSame(['today'], array_map(fn ($row) => $row->closedReason, $today->rows));
        $this->assertSame(['earlier'], array_map(fn ($row) => $row->closedReason, $older->rows));
    }

    public function test_changes_after_the_cursor_and_a_gap_when_older_ones_were_pruned(): void
    {
        foreach ([5, 6, 7] as $sequence) {
            ProblemChange::create($sequence, new ProblemTransition(null, ProblemTransitionType::Preferences, ''));
        }

        $after = $this->read()->transitions($this->owner, new ProblemCursor(5, 'read-1'));
        $gap = $this->read()->transitions($this->owner, new ProblemCursor(2, 'read-2'));

        $this->assertSame([[6, 7], 7, false, false], [
            array_map(fn ($entry) => $entry->sequence, $after->entries),
            $after->nextSequence,
            $after->hasMore,
            $after->retentionGap,
        ]);
        $this->assertTrue($gap->retentionGap);
    }

    public function test_anyone_but_the_owner_reads_nothing(): void
    {
        $this->journal->user('Kim')->actAs('Kim');

        $this->expectException(ProblemRefused::class);

        $this->read()->summary($this->owner);
    }

    private function read(): ProblemConsoleRead
    {
        return $this->app->make(ProblemConsoleRead::class);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function problemViewOf(array $query): ProblemView
    {
        return ProblemView::fromRequest(Request::create('/', 'GET', $query), $this->owner);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function history(array $query): ProblemHistoryView
    {
        return ProblemHistoryView::fromRequest(Request::create('/', 'GET', $query), $this->owner);
    }

    private function problem(string $service, ProblemSeverity $severity, CarbonImmutable|null $since = null): Problem
    {
        return Problem::create(new ProblemObservation(
            new ProblemSubject(ProblemType::InstallationService, $service),
            $severity,
            "Installation · {$service}",
            $since ?? CarbonImmutable::parse('2026-11-28 14:40:00'),
            "The updater could not bring back {$service} after 5 tries",
            ProblemReason::Stopped,
            'It stopped.',
            "Read its log on the journal's machine for the cause.",
            "docker compose logs {$service} --tail 50",
            null,
        ));
    }
}
