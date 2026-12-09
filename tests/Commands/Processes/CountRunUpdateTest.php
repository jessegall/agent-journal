<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Models\ProcessRun;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A captured chunk counts its run's next live update, at most one a second, and a run that is gone counts nothing.
 */
#[TestsCommand(CountRunUpdateCommand::class)]
final class CountRunUpdateTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_update_is_counted_once_a_second(): void
    {
        $run = $this->runWithSegment();
        $segmentId = $run->segments()->sole()->id;

        $this->countUpdate($run->id, $segmentId);
        $this->countUpdate($run->id, $segmentId);
        $this->travel(2)->seconds();
        $this->countUpdate($run->id, $segmentId);

        $this->assertSame(2, ProcessRun::query()->findOrFail($run->id)->update_sequence);
    }

    public function test_a_run_that_is_gone_counts_nothing(): void
    {
        $run = $this->runWithSegment();

        $this->countUpdate('01jr0000000000000000000009', $run->segments()->sole()->id);

        $this->assertSame(0, ProcessRun::query()->findOrFail($run->id)->update_sequence);
    }

    private function runWithSegment(): ProcessRun
    {
        return $this->journal->owner()->agent('Runner')->actAs('Runner')
            ->processRun('Print', 'yes')
            ->runningSegment('Print', new SegmentKey(1, 1, 'yes'))
            ->processRunCalled('Print');
    }

    private function countUpdate(string $runId, string $segmentId): void
    {
        $this->journal->asSystem(new CountRunUpdateCommand($runId, $segmentId));
    }
}
