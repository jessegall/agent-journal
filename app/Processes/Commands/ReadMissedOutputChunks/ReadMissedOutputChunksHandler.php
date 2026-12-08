<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadMissedOutputChunks;

use App\Bus\Contracts\CommandHandler;
use App\Processes\LiveReader;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads the live readers on over the segments written recently.
 */
final readonly class ReadMissedOutputChunksHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('recentlyWrittenSegments')]
        #[Scoped(ProcessRunResolver::HOLDING_RECENTLY_WRITTEN_SEGMENTS, ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $runs,

        // ----------[ Dependencies ]----------

        private LiveReader $reader,

    ) {}

    /**
     * Reads on each segment written within the lookback, the newest first and each locked; a segment already read to its
     * end does nothing. Answers how many segments were looked at.
     */
    public function handle(ReadMissedOutputChunksCommand $command): int
    {
        $segments = $this->recentSegmentsOf($this->runs->resolve());

        foreach ($segments as $segment) {
            $this->reader->read($segment);
        }

        return $segments->count();
    }

    /**
     * The segments of these runs written within the lookback, the newest first, at most one catch-up's worth.
     *
     * @param  Collection<int, ProcessRun>  $runs
     * @return Collection<int, SegmentRun>
     */
    private function recentSegmentsOf(Collection $runs): Collection
    {
        $segments = $runs->flatMap(static fn (ProcessRun $run) => $run->recentlyWrittenSegments);

        return $segments->sortByDesc('updated_at')->take(SegmentRun::CATCH_UP_LIMIT)->values();
    }
}
