<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Events\ProblemChanged;
use Domain\Problems\Events\ProblemPreferencesChanged;
use Domain\Problems\Listeners\RecordProblemChange;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Resolvers\ProblemChangeResolver;
use Domain\Problems\Support\ProblemChangePrune;
use Domain\Problems\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * Each problem change is numbered in the transaction that made it.
 */
#[TestsMachinery(RecordProblemChange::class)]
final class RecordProblemChangeTest extends TestCase
{
    use RefreshHookDatabase;

    private const string PROBLEM = '01JPROBLEM0000000000000001';

    public function test_a_committed_change_is_numbered_once_and_a_rolled_back_one_not_at_all(): void
    {
        $title = 'mac-1.home fails';
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::New, $title));

        try {
            DB::transaction(function () use ($title): void {
                $this->app->make(RecordProblemChange::class)
                    ->handle(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Cleared, $title));

                throw new RuntimeException('rolled back');
            });
        } catch (RuntimeException) {
            // The change was rolled back with its transaction.
        }

        $this->assertSame(
            [[1, ProblemTransitionType::New, $title]],
            ProblemChange::query()->afterSequence(0)->get()
                ->map(fn (ProblemChange $change) => [$change->sequence, $change->transition, $change->label])
                ->all(),
        );
    }

    public function test_later_writers_get_later_numbers_and_quiet_changes_carry_no_label(): void
    {
        $title = 'build-2 runs 6.1.4';
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Fixed, $title));
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::HandedOff, $title));
        $this->record(new ProblemPreferencesChanged(ActorReference::forUser('01JOWNER000000000000000001')));

        $this->assertSame(
            [[1, $title, self::PROBLEM], [2, null, self::PROBLEM], [3, null, null]],
            ProblemChange::query()->afterSequence(0)->get()
                ->map(fn (ProblemChange $change) => [$change->sequence, $change->label, $change->problem_id])
                ->all(),
        );
        $this->assertSame(3, ProblemChangeResolver::latestSequence()->resolve());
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
