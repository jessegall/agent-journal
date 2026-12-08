<?php

declare(strict_types=1);

namespace App\Processes\Commands\CleanProcessOutput;

use App\Bus\Contracts\CommandHandler;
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
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;

/**
 * Previews or removes the stored output of ended runs; any run that has not ended refuses the whole clean.
 */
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
     * @throws CleanRefused
     */
    public function handle(CleanProcessOutputCommand $command): CleanPreview
    {
        $runs = $this->runs->resolve();

        $this->assertRunsEnded($runs);

        $segments = $this->segmentsOf($runs);

        $chunks = $this->chunksOf($segments);

        return $this->cleanCapture($command, $runs, $segments, $chunks);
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
     * @param  Collection<int, ProcessRun>  $runs
     * @param  Collection<int, SegmentRun>  $segments
     * @param  Collection<int, OutputChunk>  $chunks
     */
    private function preview(Collection $runs, Collection $segments, Collection $chunks, bool $isRemoved): CleanPreview
    {
        $runIds = array_values($runs->map(static fn (ProcessRun $run) => $run->id)->all());
        $segmentRunIds = array_values($segments->map(static fn (SegmentRun $segment) => $segment->id)->all());

        $bytes = (int) $chunks->sum('length');

        return new CleanPreview(
            $runIds,
            $segmentRunIds,
            $bytes,
            $isRemoved,
        );
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     * @param  Collection<int, OutputChunk>  $chunks
     */
    private function removeCapture(Collection $segments, Collection $chunks): void
    {
        $disk = $this->disks->disk(OutputRecorder::DISK);

        foreach ($chunks as $chunk) {
            $disk->delete($chunk->storage_path);
        }

        foreach ($segments as $segment) {
            $segment->markCapture(CaptureStatus::Removed);
        }
    }

    /**
     * @param  Collection<int, ProcessRun>  $runs
     * @param  Collection<int, SegmentRun>  $segments
     * @param  Collection<int, OutputChunk>  $chunks
     */
    private function cleanCapture(
        CleanProcessOutputCommand $command,
        Collection $runs,
        Collection $segments,
        Collection $chunks,
    ): CleanPreview {
        $isPreview = $command->isPreview;
        $preview = $this->preview($runs, $segments, $chunks, ! $isPreview);

        if ($isPreview) {
            return $preview;
        }

        $this->removeCapture($segments, $chunks);

        return $preview;
    }
}
