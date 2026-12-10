<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\FinishSegmentRun\FinishSegmentRunCommand;
use App\Deprecated\Processes\Commands\StartSegmentRun\StartSegmentRunCommand;
use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A started segment ends, drains and marks what it captured; one whose output did not drain is incomplete.
 */
#[TestsCommand(FinishSegmentRunCommand::class)]
final class FinishSegmentRunTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_segment_whose_output_did_not_drain_ends_incomplete(): void
    {
        $run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Read', 'cat composer.json');
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'cat'));
        $this->journal->asSystem(new StartSegmentRunCommand($run->id, $segment->id, 'host-1', 42));

        $this->journal->asSystem(new FinishSegmentRunCommand($run->id, $segment->id, SegmentEnd::exited(0), false));

        $segment->refresh();
        $this->assertSame([LifecycleStatus::Ended, CaptureStatus::Incomplete], [$segment->lifecycle, $segment->capture_state]);
    }
}
