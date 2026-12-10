<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\ReadMissedOutputChunks\ReadMissedOutputChunksCommand;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Models\ReaderPosition;
use App\Deprecated\Processes\Models\SegmentRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A segment whose live read was missed, its last chunk too, is read to its end by the next catch-up scan, and a segment
 * written long ago is left alone.
 */
#[TestsCommand(ReadMissedOutputChunksCommand::class)]
final class ReadMissedOutputChunksTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_segment_whose_live_read_was_missed_is_read_to_its_end_by_the_scan(): void
    {
        $segment = $this->runMissedLive();

        $this->journal->asSystem(new ReadMissedOutputChunksCommand());

        $expected = ['stdout' => strlen(self::PASSED_OUTPUT)];
        $actual = $this->livePositionOf($segment->id)->checkpoint->offsets;
        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_a_segment_written_before_the_lookback_is_left_alone(): void
    {
        $segment = $this->runMissedLive();
        $this->travel(11)->minutes();

        $this->journal->asSystem(new ReadMissedOutputChunksCommand());

        $condition = ReaderPosition::query()->where('segment_run_id', $segment->id)->where(
            'purpose',
            PositionPurpose::Live->value,
        )->exists();
        $this->assertFalse(
            $condition,
        );
    }

    private function livePositionOf(string $segmentId): ReaderPosition
    {
        return ReaderPosition::query()
            ->where('segment_run_id', $segmentId)
            ->where('purpose', PositionPurpose::Live->value)
            ->sole();
    }

    /**
     * A run whose live read is missed: the position its capture's live read made is taken away again.
     */
    private function runMissedLive(): SegmentRun
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);
        $segment->deleteReaderPosition($this->livePositionOf($segment->id)->id);

        return $segment;
    }
}
