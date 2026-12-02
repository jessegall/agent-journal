<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\CleanProcessOutput\CleanProcessOutputCommand;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Exceptions\CleanRefused;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\OutputRecorder;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A preview lists what goes and a clean marks the output removed; a run that has not ended keeps its output.
 */
#[TestsCommand(CleanProcessOutputCommand::class)]
final class CleanProcessOutputTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private PartRun $part;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openAcmeRequest();
        $this->part = $this->normalRun(0, self::PASSED_OUTPUT);
    }

    public function test_a_preview_lists_what_goes_and_a_clean_marks_the_output_removed(): void
    {
        $this->storedRun()->markStopped('done');

        $preview = $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->part->process_run_id], true));
        $this->assertSame([$this->part->id], $preview->partRunIds);
        $this->assertSame(strlen(self::PASSED_OUTPUT), $preview->bytes);
        $this->assertSame(CaptureStatus::Complete, $this->part->refresh()->capture_state);

        $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->part->process_run_id], false));

        $this->assertSame(CaptureStatus::Removed, $this->part->refresh()->capture_state);
        $chunk = OutputChunk::query()->where('part_run_id', $this->part->id)->sole();
        Storage::disk(OutputRecorder::DISK)->assertMissing($chunk->storage_path);
    }

    public function test_a_run_that_has_not_ended_keeps_its_output(): void
    {
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new CleanProcessOutputCommand([$this->part->process_run_id], false)),
            CleanRefused::class,
        );
    }

    private function storedRun(): ProcessRun
    {
        return ProcessRun::query()->withoutGlobalScopes()->findOrFail($this->part->process_run_id);
    }
}
