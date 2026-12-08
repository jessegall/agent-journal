<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Problems\Commands\RecordProblemObservation\RecordProblemObservationCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Models\Problem;
use Domain\Problems\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * The first observation of a subject opens its problem; the same observation again keeps that one problem.
 */
#[TestsCommand(RecordProblemObservationCommand::class)]
final class RecordProblemObservationTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_subject_keeps_one_active_problem(): void
    {
        $this->journal->owner();
        $observation = new BrowserError('TypeError: x is undefined', 'resources/js/app.ts:12')->observedAt(CarbonImmutable::now());

        $this->journal->asSystem(new RecordProblemObservationCommand($observation));
        $this->journal->asSystem(new RecordProblemObservationCommand($observation));

        $active = Problem::query()->activeFor($observation->subject)->get();

        $this->assertCount(1, $active);
        $this->assertSame(1, Problem::query()->count());
    }
}
