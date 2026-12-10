<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Models\OutputChunk;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/**
 * What a clean removes, or removed: the runs, their segments and the bytes of stored output.
 *
 * @deprecated
 */
final class CleanPreview extends Data
{
    /**
     * @param  list<string>  $runIds
     * @param  list<string>  $segmentRunIds
     */
    public function __construct(
        public readonly array $runIds,
        public readonly array $segmentRunIds,
        public readonly int $bytes,
        public readonly bool $isRemoved,
    ) {}

    /**
     * @param  Collection<int, ProcessRun>  $runs
     * @param  Collection<int, SegmentRun>  $segments
     * @param  Collection<int, OutputChunk>  $chunks
     */
    public static function preview(Collection $runs, Collection $segments, Collection $chunks, bool $isRemoved): self
    {
        $runIds = array_values($runs->map(static fn (ProcessRun $run) => $run->id)->all());
        $segmentRunIds = array_values($segments->map(static fn (SegmentRun $segment) => $segment->id)->all());

        $bytes = (int) $chunks->sum('length');

        return new self(
            $runIds,
            $segmentRunIds,
            $bytes,
            $isRemoved,
        );
    }
}
