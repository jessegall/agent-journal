<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Commands;

use Domain\Problems\Commands\RecordBrowserError\RecordBrowserErrorCommand;
use Domain\Problems\Dtos\BrowserError;
use Domain\Problems\Models\Problem;
use Domain\Problems\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * A browser error opens its problem the first time; the same error again keeps that one problem.
 */
#[TestsCommand(RecordBrowserErrorCommand::class)]
final class RecordBrowserErrorTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_subject_keeps_one_active_problem(): void
    {
        $this->journal->owner();
        $error = new BrowserError('TypeError: x is undefined', 'resources/js/app.ts:12');

        $this->journal->asSystem(new RecordBrowserErrorCommand($error));
        $this->journal->asSystem(new RecordBrowserErrorCommand($error));

        $active = Problem::query()->activeFor($error->subject())->get();

        $this->assertCount(1, $active);
        $this->assertSame(1, Problem::query()->count());
    }
}
