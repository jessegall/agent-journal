<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Http\Processes\ActivityProjection;
use App\Deprecated\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Deprecated\Processes\Commands\ReadSegmentLive\ReadSegmentLiveHandler;
use App\Deprecated\Processes\Enums\InterpretationStatus;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Models\ReaderPosition;
use App\Deprecated\Processes\Models\SegmentRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;
use Tests\Deprecated\TestCase;

/**
 * A segment is read live into a provisional position, a slice at a time to its end, a read with nothing new changes
 * nothing, and an oversized record fails the reader alone while capture goes on.
 */
#[TestsCommand(ReadSegmentLiveCommand::class)]
final class ReadSegmentLiveTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_segment_is_read_live_into_a_provisional_position(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $this->journal->run(new ReadSegmentLiveCommand($segment->id));

        $position = $this->livePosition($segment);
        $this->assertSame(InterpretationStatus::Provisional, $position->interpretation);
        $this->assertSame(['stdout' => strlen(self::PASSED_OUTPUT)], $position->checkpoint->offsets);
    }

    public function test_an_oversized_record_fails_the_reader_alone_and_capture_goes_on(): void
    {
        $segment = $this->normalRun(0, str_repeat('x', 70_000)."\n".self::PASSED_OUTPUT);

        $this->journal->run(new ReadSegmentLiveCommand($segment->id));
        $this->assertSame(InterpretationStatus::ReaderFailed, $this->livePosition($segment)->interpretation);
        $activity = $this->app->make(ActivityProjection::class)->ofSegment($segment->refresh());
        $this->assertSame(70_001 + strlen(self::PASSED_OUTPUT), $activity->bytes['stdout']);
    }

    #[TimeLimit(5, 'It writes and reads back an output longer than a slice, one slice at a time, which passes two seconds under a parallel run.')]
    public function test_an_output_longer_than_a_slice_is_read_to_its_end_in_slices(): void
    {
        $output = str_repeat("checking a line of the output\n", 7_000).self::PASSED_OUTPUT;
        $segment = $this->normalRun(0, $output);

        $this->journal->run(new ReadSegmentLiveCommand($segment->id));

        $this->assertGreaterThan(ReadSegmentLiveHandler::SLICE_BYTE_LIMIT, strlen($output));
        $this->assertSame(['stdout' => strlen($output)], $this->livePosition($segment)->checkpoint->offsets);
    }

    public function test_a_read_with_nothing_new_leaves_the_position_as_it_was(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);
        $this->journal->run(new ReadSegmentLiveCommand($segment->id));
        $before = $this->livePosition($segment);

        $this->travel(5)->seconds();
        $this->journal->run(new ReadSegmentLiveCommand($segment->id));

        $this->assertEquals($before->updated_at, $this->livePosition($segment)->updated_at);
    }

    private function livePosition(SegmentRun $segment): ReaderPosition
    {
        return ReaderPosition::query()
            ->where('segment_run_id', $segment->id)
            ->where('purpose', PositionPurpose::Live->value)
            ->sole();
    }
}
