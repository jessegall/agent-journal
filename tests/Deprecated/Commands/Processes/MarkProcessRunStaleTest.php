<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\MarkProcessRunStale\MarkProcessRunStaleCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A run marked stale keeps the reason it went stale for.
 */
#[TestsCommand(MarkProcessRunStaleCommand::class)]
final class MarkProcessRunStaleTest extends TestCase
{
    use RefreshHookDatabase;

    private const string REASON = 'rules-changed';

    public function test_the_run_is_stale_with_its_reason(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->createProcessRun('Read', 'cat composer.json');

        $this->journal->run(new MarkProcessRunStaleCommand($run->id, self::REASON));

        $this->assertSame([true, self::REASON], [$run->refresh()->isStale(), $run->stale_reason]);
    }
}
