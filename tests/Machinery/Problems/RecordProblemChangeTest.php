<?php

declare(strict_types=1);

namespace Tests\Machinery\Problems;

use App\Events\Problems\ProblemChanged;
use App\Events\Problems\ProblemPreferencesChanged;
use App\Listeners\Problems\RecordProblemChange;
use App\Models\Problems\ProblemChange;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\ProblemChangePrune;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * Each problem change is numbered in the transaction that made it: a committed change leaves one row with the next
 * number, a rolled-back one none, later writers get later numbers, only announced changes carry a label, and the
 * prune removes only what is older than a day (stories 'An owner misses a live update during a disconnect' and
 * 'Several problems change between two broadcasts', the server half).
 */
#[TestsMachinery(RecordProblemChange::class)]
final class RecordProblemChangeTest extends TestCase
{
    use RefreshHookDatabase;

    private const string PROBLEM = '01JPROBLEM0000000000000001';

    public function test_a_committed_change_is_numbered_once_and_a_rolled_back_one_not_at_all(): void
    {
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::New, 'mac-1.home fails'));

        try {
            DB::transaction(function (): void {
                $this->app->make(RecordProblemChange::class)
                    ->handle(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Cleared, 'mac-1.home fails'));

                throw new RuntimeException('rolled back');
            });
        } catch (RuntimeException) {
            // The change was rolled back with its transaction.
        }

        $this->assertSame(
            [[1, ProblemTransitionType::New, 'mac-1.home fails']],
            ProblemChange::query()->afterSequence(0)->get()
                ->map(fn (ProblemChange $change) => [$change->sequence, $change->transition, $change->label])
                ->all(),
        );
    }

    public function test_later_writers_get_later_numbers_and_quiet_changes_carry_no_label(): void
    {
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Fixing, 'build-2 runs 6.1.4'));
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::HandedOff, 'build-2 runs 6.1.4'));
        $this->record(new ProblemPreferencesChanged(ActorReference::forUser('01JOWNER000000000000000001')));

        $this->assertSame(
            [[1, 'build-2 runs 6.1.4', self::PROBLEM], [2, '', self::PROBLEM], [3, '', null]],
            ProblemChange::query()->afterSequence(0)->get()
                ->map(fn (ProblemChange $change) => [$change->sequence, $change->label, $change->problem_id])
                ->all(),
        );
        $this->assertSame(3, ProblemChange::latestSequence());
    }

    public function test_the_prune_removes_only_changes_older_than_a_day(): void
    {
        $start = CarbonImmutable::parse('2026-11-27 10:00:00');
        $this->journal->travelTo($start);
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::New, 'old'));
        $this->journal->travelTo($start->addHours(2));
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Cleared, 'newer'));

        $this->app->make(ProblemChangePrune::class)->prune($start->addHours(24)->addMinute());

        $this->assertSame([2], ProblemChange::query()->afterSequence(0)->pluck('sequence')->all());
    }

    private function record(ProblemChanged|ProblemPreferencesChanged $event): void
    {
        DB::transaction(fn () => $this->app->make(RecordProblemChange::class)->handle($event));
    }
}
