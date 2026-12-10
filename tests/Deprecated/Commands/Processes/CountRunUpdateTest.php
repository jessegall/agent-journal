<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Models\ProcessRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A captured chunk counts its run's next live update, and a run that is gone counts nothing.
 */
#[TestsCommand(CountRunUpdateCommand::class)]
final class CountRunUpdateTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_each_update_takes_the_next_number(): void
    {
        $run = $this->runWithSegment();
        $segmentId = $run->segments()->sole()->id;

        $this->countUpdate($run->id, $segmentId);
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
