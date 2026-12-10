<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use App\Actors\ActorReference;
use Domain\Problems\Commands\RecordProblemChange\RecordProblemChangeCommand;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Events\ProblemChanged;
use Domain\Problems\Events\ProblemPreferencesChanged;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Tests\TestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * Each problem change is numbered in the transaction that made it.
 */
#[TestsCommand(RecordProblemChangeCommand::class)]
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
                $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Cleared, $title));

                throw new RuntimeException('rolled back');
            });
        } catch (RuntimeException) {
            // The change was rolled back with its transaction.
        }

        $actual = ProblemChange::query()->afterSequence(0)->get()
            ->map(fn (ProblemChange $change) => [$change->sequence, $change->transition, $change->label])
            ->all();
        $this->assertSame(
            [[1, ProblemTransitionType::New, $title]],
            $actual,
        );
    }

    public function test_later_writers_get_later_numbers_and_quiet_changes_carry_no_label(): void
    {
        $title = 'build-2 runs 6.1.4';
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::Fixed, $title));
        $this->record(new ProblemChanged(self::PROBLEM, ProblemTransitionType::HandedOff, $title));
        $this->record(new ProblemPreferencesChanged(ActorReference::forUser('01JOWNER000000000000000001')));

        $actual = ProblemChange::query()->afterSequence(0)->get()
            ->map(fn (ProblemChange $change) => [$change->sequence, $change->label, $change->problem_id])
            ->all();
        $this->assertSame(
            [[1, $title, self::PROBLEM], [2, null, self::PROBLEM], [3, null, null]],
            $actual,
        );
        $this->assertSame(3, (int) ProblemChange::query()->max('sequence'));
    }

    private function record(ProblemChanged|ProblemPreferencesChanged $event): void
    {
        $this->journal->asSystem(RecordProblemChangeCommand::of($event->transition()));
    }
}
