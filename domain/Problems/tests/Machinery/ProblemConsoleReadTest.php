<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use App\Access\AccessConfiguration;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemObservation;
use Domain\Problems\Data\ProblemSubject;
use Domain\Problems\Dtos\ProblemCursor;
use Domain\Problems\Dtos\ProblemHistoryView;
use Domain\Problems\Dtos\ProblemTransition;
use Domain\Problems\Dtos\ProblemView;
use Domain\Problems\Enums\ProblemReason;
use Domain\Problems\Enums\ProblemSection;
use Domain\Problems\Enums\ProblemSeverity;
use Domain\Problems\Enums\ProblemStatus;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Enums\ProblemType;
use Domain\Problems\Exceptions\ProblemRefused;
use Domain\Problems\Http\ProblemConsoleRead;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Support\InstallationProblemScanner;
use Domain\Problems\Tests\TestCase;
use Illuminate\Http\Request;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The owner reads the console by SQL counts and stable pages.
 */
#[TestsMachinery(ProblemConsoleRead::class)]
final class ProblemConsoleReadTest extends TestCase
{
    use RefreshHookDatabase;

    private ActorReference $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->owner = $this->app->make(AccessConfiguration::class)->owner();
    }

    public function test_the_summary_counts_open_hidden_and_history_apart(): void
    {
        $this->problem('web', ProblemSeverity::Error);
        $this->problem('queue', ProblemSeverity::Warning);
        $hidden = $this->problem('reverb', ProblemSeverity::Error);
        $hidden->createProblemIgnore($this->owner);
        $this->problem('share', ProblemSeverity::Error)->close(ProblemStatus::Cleared, 'back', CarbonImmutable::now());
        $this->problem('ticker', ProblemSeverity::Error)->close(ProblemStatus::Fixed, 'fixed', CarbonImmutable::now());

        $summary = $this->read()->summary($this->owner);

        $this->assertSame(
            [1, 1, 1, 1, 1, $this->owner->actorId()],
            [
                $summary->errors, $summary->warnings, $summary->ignored, $summary->cleared, $summary->fixed,
                $summary->ownerId,
            ],
        );
    }

    public function test_open_is_filtered_by_severity_and_hidden_records_are_their_list(): void
    {
        $this->problem('web', ProblemSeverity::Error);
        $this->problem('queue', ProblemSeverity::Warning);
        $this->problem('reverb', ProblemSeverity::Error)->createProblemIgnore($this->owner);

        $errors = $this->read()->console($this->owner, $this->problemViewOf(['problemSeverity' => 'error']));
        $ignored = $this->read()->console($this->owner, $this->problemViewOf(['problemSection' => 'ignored']));

        $this->assertSame([InstallationProblemScanner::sourceOf('web')], array_map(fn ($record) => $record->source, $errors->items));
        $this->assertSame(ProblemSection::Ignored, $ignored->section);
        $this->assertSame([InstallationProblemScanner::sourceOf('reverb')], array_map(fn ($record) => $record->source, $ignored->items));
    }

    public function test_pages_hold_25_records_newest_first_and_a_cursor_is_bound_to_its_list(): void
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
        $ids = array_map(fn ($record) => $record->id, [...$first->items, ...$second->items]);

        $this->assertSame([25, 1, null], [count($first->items), count($second->items), $second->next]);
        $this->assertSame(array_values(array_unique($ids)), $ids);
        $this->assertSame(array_reverse(Problem::query()->active()->orderBy('id')->pluck('id')->all()), $ids);
        $this->assertNull($elsewhere->previous);
    }

    public function test_fixed_for_you_splits_today_from_older_fixes_in_the_browsers_zone(): void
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

        $this->assertSame(['today'], array_map(fn ($record) => $record->closedReason, $today->items));
        $this->assertSame(['earlier'], array_map(fn ($record) => $record->closedReason, $older->items));
    }

    public function test_the_pinned_local_day_partitions_the_fixes_and_a_cursor_of_another_day_starts_over(): void
    {
        $now = CarbonImmutable::parse('2026-11-28 23:30:00');
        $this->journal->travelTo($now);

        foreach (range(1, 26) as $number) {
            $this->problem("fixed-{$number}", ProblemSeverity::Error)->close(ProblemStatus::Fixed, 'today', $now->subMinutes($number));
        }

        $query = ['historySection' => 'fixed', 'historyZone' => 'UTC', 'historyDay' => '2026-11-28'];
        $first = $this->read()->history($this->owner, $this->history($query));
        $nextDay = $this->history([...$query, 'historyDay' => '2026-11-29', 'historyCursor' => $first->next]);
        $unknown = $this->history([...$query, 'historyDay' => '2026-02-30']);

        $this->assertSame('2026-11-29', $nextDay->day->format('Y-m-d'));
        $this->assertSame(0, $nextDay->page->offset);
        $this->assertSame('2026-11-28', $unknown->day->format('Y-m-d'));
        $this->assertCount(25, $first->items);
    }

    public function test_changes_after_the_cursor_and_a_gap_when_older_ones_were_pruned(): void
    {
        foreach ([5, 6, 7] as $sequence) {
            ProblemChange::create($sequence, new ProblemTransition(null, ProblemTransitionType::Preferences, ''));
        }

        $after = $this->read()->transitions(new ProblemCursor(5));
        $gap = $this->read()->transitions(new ProblemCursor(2));

        $this->assertSame([[6, 7], 7, false, false], [
            array_map(fn ($entry) => $entry->sequence, $after->entries),
            $after->nextSequence,
            $after->hasMore,
            $after->hasRetentionGap,
        ]);
        $this->assertTrue($gap->hasRetentionGap);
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
            InstallationProblemScanner::sourceOf($service),
            $since ?? CarbonImmutable::parse('2026-11-28 14:40:00'),
            "The updater could not bring back {$service} after 5 tries",
            ProblemReason::Stopped,
            'It stopped.',
            "Read its log on the journal's machine for the cause.",
            "docker compose logs {$service} --tail 50",
        ));
    }
}
