<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Deprecated\Processes\Enums\CaptureStatus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A segment run keeps the capture state it was marked with.
 */
#[TestsCommand(MarkSegmentRunCaptureCommand::class)]
final class MarkSegmentRunCaptureTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    public function test_the_segment_run_keeps_its_capture_state(): void
    {
        $this->openAcmeRequest();
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $this->journal->asSystem(new MarkSegmentRunCaptureCommand($segment->process_run_id, $segment->id, CaptureStatus::Corrupt));

        $this->assertSame(CaptureStatus::Corrupt, $segment->refresh()->capture_state);
    }
}
