<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Processes\Commands\MarkRunsStale\MarkRunsStaleCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Every unfinished run of a project, and none of another project, is marked stale with the reason and counted.
 */
#[TestsCommand(MarkRunsStaleCommand::class)]
final class MarkRunsStaleTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_only_the_unfinished_runs_of_the_project_go_stale_and_are_counted(): void
    {
        $staleReason = 'the rules changed';
        $this->journal->owner()->project('Shop')->agent('Runner')->agent('Shopper', 'agent', 'Shop')
            ->actAs('Shopper')
            ->processRun('Elsewhere', 'cat composer.json')
            ->runningSegment('Elsewhere', new SegmentKey(1, 1, 'cat'));
        $run = $this->journal->actAs('Runner')
            ->processRun('Read', 'cat composer.json')
            ->runningSegment('Read', new SegmentKey(1, 1, 'cat'))
            ->processRunCalled('Read');

        $count = $this->app->make(CommandBus::class)->run(new MarkRunsStaleCommand($run->project_id, $staleReason))->get();

        $this->assertSame(1, $count);
        $this->assertSame([true, $staleReason], [$run->refresh()->isStale(), $run->stale_reason]);
    }
}
