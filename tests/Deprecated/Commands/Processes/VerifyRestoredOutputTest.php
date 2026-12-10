<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\VerifyRestoredOutput\VerifyRestoredOutputCommand;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\OutputRecorder;
use Illuminate\Support\Facades\Storage;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * Restored output counts only when every byte matches.
 */
#[TestsCommand(VerifyRestoredOutputCommand::class)]
final class VerifyRestoredOutputTest extends TestCase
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

    public function test_restored_output_counts_only_when_every_byte_matches(): void
    {
        $path = OutputChunk::query()->where('segment_run_id', $this->segment->id)->sole()->storage_path;
        Storage::disk(OutputRecorder::DISK)->put($path, 'X'.substr(self::PASSED_OUTPUT, 1));

        $validation = new VerifyRestoredOutputCommand($this->segment->process_run_id);
        $this->assertSame([CaptureStatus::Corrupt], $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($validation)->get()->states());

        Storage::disk(OutputRecorder::DISK)->put($path, self::PASSED_OUTPUT);
        $this->assertSame([CaptureStatus::Complete], $this->journal->actAsUserId(TestId::of(7))->runUnkeyed($validation)->get()->states());
    }
}
