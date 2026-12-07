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
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped([ProcessRun::class, SegmentRun::class], new PredicateScope('cleaningBatch', new Bind('runIds')))]

/**
 * Previews or removes the stored output of ended runs; any run that has not ended refuses the whole clean.
 */
final readonly class CleanProcessOutputHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     * @param  SegmentRunResolver<Collection<int, SegmentRun>>  $segments
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private ProcessRunResolver $runs,

        #[Resolve(Resolve::COLLECTION)]
        private SegmentRunResolver $segments,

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

        $segments = $this->segments->resolve();

        $chunks = $this->chunksOf($segments);

        return $this->cleanCapture($command, $runs, $segments, $chunks);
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
