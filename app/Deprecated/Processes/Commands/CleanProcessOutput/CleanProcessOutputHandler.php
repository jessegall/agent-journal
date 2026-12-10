<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\CleanProcessOutput;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Deprecated\Processes\Data\CleanPreview;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Exceptions\CleanRefused;
use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\OutputRecorder;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;
use App\Deprecated\Processes\Commands\CleanProcessOutput\CleanProcessOutputCommand;

/**
 * Previews or removes the stored output of ended runs; any run that has not ended refuses the whole clean.
 *
 * @deprecated
 */
#[Atomic]
final readonly class CleanProcessOutputHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('segments')]
        private ProcessRunResolver $runs,

        // ----------[ Dependencies ]----------

        private Factory $disks,

    ) {}

    /**
     * @return Generator<int, MarkSegmentRunCaptureCommand, mixed, CleanPreview>
     *
     * @throws CleanRefused
     */
    public function handle(CleanProcessOutputCommand $command): Generator
    {
        $runs = $this->runs->cleaningBatch($command->runIds)->resolve();

        $this->assertRunsEnded($runs);

        $segments = $this->segmentsOf($runs);
        $chunks = $this->chunksOf($segments);

        $isPreview = $command->isPreview;

        $preview = CleanPreview::preview($runs, $segments, $chunks, ! $isPreview);

        if ($isPreview) {
            return $preview;
        }

        $this->deleteChunkFiles($chunks);

        foreach ($segments as $segment) {
            yield new MarkSegmentRunCaptureCommand($segment->process_run_id, $segment->id, CaptureStatus::Removed);
        }

        return $preview;
    }

    /**
     * The segments of these runs, at most one cleaning batch of them.
     *
     * @param  Collection<int, ProcessRun>  $runs
     * @return Collection<int, SegmentRun>
     */
    private function segmentsOf(Collection $runs): Collection
    {
        return $runs->flatMap(static fn (ProcessRun $run) => $run->segments)->take(SegmentRun::CLEANING_BATCH);
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     * @return Collection<int, OutputChunk>
     */
    private function chunksOf(Collection $segments): Collection
    {
        return $segments->flatMap(static fn (SegmentRun $segment) => $segment->chunks)->take(100_000);
    }

    /** @param Collection<int, ProcessRun> $runs */
    private function assertRunsEnded(Collection $runs): void
    {
        foreach ($runs as $run) {
            if (! $run->lifecycle->isFinal()) {
                throw CleanRefused::notEnded($run->id);
            }
        }
    }

    /**
     * @param  Collection<int, OutputChunk>  $chunks
     */
    private function deleteChunkFiles(Collection $chunks): void
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);

        foreach ($chunks as $chunk) {
            $disk->delete($chunk->storage_path);
        }
    }
}
