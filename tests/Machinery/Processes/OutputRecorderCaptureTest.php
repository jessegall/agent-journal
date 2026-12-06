<?php

declare(strict_types=1);

namespace Tests\Machinery\Processes;

use App\Actors\ActorReference;
use App\Processes\Dtos\CapturedChunk;
use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\OutputStream;
use App\Processes\Exceptions\OutputStorageFailed;
use App\Processes\Execution\SpawnedProcess;
use App\Processes\ManifestCheck;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ProcessOutputDisk;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissionFactory;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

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
        $recorder = $this->app->make(OutputRecorder::class);
        $recorder->append(new CapturedChunk($segment, OutputStream::Stdout, 'first ', CarbonImmutable::now()));
        $recorder->append(new CapturedChunk($segment, OutputStream::Stdout, 'second', CarbonImmutable::now()));

        Storage::disk(OutputRecorder::DISK)->delete(
            OutputChunk::query()->where('segment_run_id', $segment->id)->where('offset', 0)->firstOrFail()->storage_path,
        );

        $this->assertSame(CaptureStatus::Incomplete, $this->app->make(ManifestCheck::class)->stateOf($segment->refresh()));
    }

    public function test_a_failed_write_stops_with_storage_failed(): void
    {
        $segment = $this->segment();
        $occupied = "{$segment->process_run_id}/{$segment->id}/stdout/".str_pad('0', 20, '0', STR_PAD_LEFT).'.chunk';
        Storage::disk(OutputRecorder::DISK)->put($occupied, 'already here');

        $this->expectException(OutputStorageFailed::class);

        $this->app->make(OutputRecorder::class)->append(
            new CapturedChunk($segment, OutputStream::Stdout, 'bytes', CarbonImmutable::now()),
        );
    }

    #[TimeLimit(5, 'It waits out a short drain deadline while a background child holds the pipe.')]
    public function test_a_background_child_holding_stdout_past_the_deadline_leaves_the_drain_unfinished(): void
    {
        $process = SpawnedProcess::start(
            ['sh', '-c', 'sleep 3 & echo started'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            sys_get_temp_dir(),
            ['PATH' => (string) getenv('PATH')],
        );
        $this->assertInstanceOf(SpawnedProcess::class, $process);

        $drained = $process->drain(fn () => null, 0.5);

        $this->assertFalse($drained);
        $this->assertSame(0, $process->wait()->code);
    }

    public function test_the_output_disk_is_private_and_never_served(): void
    {
        $this->assertSame('private', config('filesystems.disks.process-output.visibility'));
        $this->assertFalse(config('filesystems.disks.process-output.serve'));
        $this->assertStringNotContainsString('public', (string) config('filesystems.disks.process-output.root'));
    }

    private function segment(): SegmentRun
    {
        $run = ProcessRun::create(ActorReference::system(), TestRunAdmissionFactory::of());
        $segment = SegmentRun::create($run, new SegmentKey(1, 1, 'head'));
        $segment->start('host', 1);
        $segment->finishProcess(SegmentEnd::exited(0));

        return $segment;
    }
}
