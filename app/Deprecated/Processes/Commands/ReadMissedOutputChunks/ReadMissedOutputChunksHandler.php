<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadMissedOutputChunks;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\AdvanceLiveReader\AdvanceLiveReaderCommand;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Processes\Commands\ReadMissedOutputChunks\ReadMissedOutputChunksCommand;

/**
 * Reads the live readers on over the segments written recently.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReadMissedOutputChunksHandler implements CommandHandler
{
    /**
     * @param  ProcessRunResolver<Collection<int, ProcessRun>>  $runs
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('recentlyWrittenSegments')]
        private ProcessRunResolver $runs,

    ) {}

    /**
     * Reads on each segment written within the lookback, the newest first and each locked; a segment already read to its
     * end does nothing. Answers how many segments were looked at.
     *
     * @return Generator<int, AdvanceLiveReaderCommand, mixed, int>
     */
    public function handle(ReadMissedOutputChunksCommand $command): Generator
    {
        $segments = $this->recentSegmentsOf($this->runs->holdingRecentlyWrittenSegments()->acrossActors()->acrossProjects()->resolve());

        foreach ($segments as $segment) {
            yield new AdvanceLiveReaderCommand($segment->process_run_id, $segment->id);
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
