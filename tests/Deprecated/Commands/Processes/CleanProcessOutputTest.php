<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\CleanProcessOutput\CleanProcessOutputCommand;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Exceptions\CleanRefused;
use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\OutputRecorder;
use Illuminate\Support\Facades\Storage;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * A preview lists what goes and a clean marks the output removed; a run that has not ended keeps its output.
 */
#[TestsCommand(CleanProcessOutputCommand::class)]
final class CleanProcessOutputTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private SegmentRun $segment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
        $this->segment = $this->normalRun(0, self::PASSED_OUTPUT);
    }

    public function test_a_preview_lists_what_goes_and_a_clean_marks_the_output_removed(): void
    {
        $this->storedRun()->markStopped('done');

        $preview = $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->segment->process_run_id], true))->get();
        $this->assertSame([$this->segment->id], $preview->segmentRunIds);
        $this->assertSame(strlen(self::PASSED_OUTPUT), $preview->bytes);
        $this->assertSame(CaptureStatus::Complete, $this->segment->refresh()->capture_state);

        $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->segment->process_run_id], false));

        $this->assertSame(CaptureStatus::Removed, $this->segment->refresh()->capture_state);
        $chunk = OutputChunk::query()->where('segment_run_id', $this->segment->id)->sole();
        Storage::disk(OutputRecorder::DISK)->assertMissing($chunk->storage_path);
    }

    public function test_a_run_that_has_not_ended_keeps_its_output(): void
    {
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestId::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->segment->process_run_id], false)),
            CleanRefused::class,
        );
    }

    private function storedRun(): ProcessRun
    {
        return ProcessRun::query()->withoutGlobalScopes()->findOrFail($this->segment->process_run_id);
    }
}
