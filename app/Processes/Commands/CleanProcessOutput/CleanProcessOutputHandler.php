<?php

declare(strict_types=1);

namespace App\Processes\Commands\CleanProcessOutput;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\MarkSegmentRunCapture\MarkSegmentRunCaptureCommand;
use App\Processes\Data\CleanPreview;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Exceptions\CleanRefused;
use App\Processes\Models\OutputChunk;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\OutputRecorder;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;

/**
 * Previews or removes the stored output of ended runs; any run that has not ended refuses the whole clean.
 */
#[Atomic]
final readonly class CleanProcessOutputHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('segments'), Scoped(ProcessRunResolver::CLEANING_BATCH, 'runIds')]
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
        $runs = $this->runs->resolve();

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
