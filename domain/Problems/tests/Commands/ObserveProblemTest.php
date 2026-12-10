<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Problems\Commands\ObserveProblem\ObserveProblemCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Models\Problem;
use Domain\Problems\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A problem seen the first time opens its problem; the same problem seen again keeps that one problem.
 */
#[TestsCommand(ObserveProblemCommand::class)]
final class ObserveProblemTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_subject_keeps_one_active_problem(): void
    {
        $this->journal->owner();
        $error = new BrowserError('TypeError: x is undefined', 'resources/js/app.ts:12');

        $observed = ObserveProblemCommand::of($error->observedAt(CarbonImmutable::now()));

        $this->journal->asSystem($observed);
        $this->journal->asSystem($observed);

        $active = Problem::query()->activeFor($error->subject())->get();

        $this->assertCount(1, $active);
        $this->assertSame(1, Problem::query()->count());
    }
}
