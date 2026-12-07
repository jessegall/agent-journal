<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Machinery;

use Carbon\CarbonImmutable;
use Domain\Problems\Commands\RecordProblemChange\RecordProblemChangeCommand;
use Domain\Problems\Enums\ProblemTransitionType;
use Domain\Problems\Events\ProblemChanged;
use Domain\Problems\Models\ProblemChange;
use Domain\Problems\Support\ProblemChangePrune;
use Domain\Problems\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;

/**
 * The prune keeps a day of problem changes for the browser to replay.
 */
#[TestsMachinery(ProblemChangePrune::class)]
final class ProblemChangePruneTest extends TestCase
{
    use RefreshHookDatabase;

    private const string PROBLEM = '01JPROBLEM0000000000000001';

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

    private function record(ProblemChanged $event): void
    {
        $this->journal->asSystem(RecordProblemChangeCommand::of($event->transition()));
    }
}
