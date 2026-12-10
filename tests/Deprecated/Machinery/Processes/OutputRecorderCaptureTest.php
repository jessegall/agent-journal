<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Processes;

use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Exceptions\OutputStorageFailed;
use App\Deprecated\Processes\ManifestValidator;
use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\OutputRecorder;
use Illuminate\Support\Facades\Storage;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\Processes\ProcessOutputDisk;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Every byte a segment writes is stored from byte zero on the private process-output disk, and the manifest notifies a
 * complete capture from a gap.
 */
#[TestsMachinery(OutputRecorder::class)]
final class OutputRecorderCaptureTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The recorder reads its runs as the engine does for the owner's view, across every project.
        $this->journal->owner();
        ProcessOutputDisk::fake();
    }

    public function test_a_removed_chunk_file_is_a_gap_in_the_manifest(): void
    {
        $segment = $this->segment();
        $this->journal->segmentOutput($segment, OutputStream::Stdout, 'first ')
            ->segmentOutput($segment, OutputStream::Stdout, 'second', 6);

        Storage::disk(OutputRecorder::DISK)->delete(
            OutputChunk::query()->where('segment_run_id', $segment->id)->where('offset', 0)->firstOrFail()->storage_path,
        );

        $resource = $segment->refresh()->load('chunks')->asResource();
        $state = $this->app->make(ManifestValidator::class)->stateOf($resource, $resource->chunks);

        $this->assertSame(CaptureStatus::Incomplete, $state);
    }

    public function test_a_failed_write_stops_with_storage_failed(): void
    {
        $segment = $this->segment();
        $occupied = "{$segment->process_run_id}/{$segment->id}/stdout/".str_pad('0', 20, '0', STR_PAD_LEFT).'.chunk';
        Storage::disk(OutputRecorder::DISK)->put($occupied, 'already here');

        $this->expectException(OutputStorageFailed::class);

        $this->app->make(OutputRecorder::class)->writeChunk(
            $segment->process_run_id,
            $segment->id,
            OutputStream::Stdout,
            0,
            'bytes',
        );
    }

    public function test_the_output_disk_is_private_and_never_served(): void
    {
        $this->assertSame('private', config('filesystems.disks.process-output.visibility'));
        $this->assertFalse(config('filesystems.disks.process-output.serve'));
        $this->assertStringNotContainsString('public', (string) config('filesystems.disks.process-output.root'));
    }

    private function segment(): SegmentRun
    {
        $run = $this->journal->agent('Runner')->actAs('Runner')->createProcessRun('Head', 'head');
        $segment = $run->createSegmentRun(new SegmentKey(1, 1, 'head'));
        $segment->start('host', 1);
        $segment->finishProcess(SegmentEnd::exited(0));

        return $segment;
    }
}
