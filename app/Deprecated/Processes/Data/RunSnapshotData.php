<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Data\SegmentSnapshotData;

/**
 * The whole current state of one run with the number of the last live update it includes; a client that missed an
 * update starts again from a snapshot.
 *
 * @deprecated
 */
#[TypeScript]
final class RunSnapshotData extends Data
{
    /**
     * @param  list<SegmentSnapshotData>  $segments
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        public readonly int $sequence,
        public readonly string $mode,
        public readonly string $lifecycle,
        public readonly bool $isRunning,
        #[DataCollectionOf(SegmentSnapshotData::class)]
        public readonly array $segments,
    ) {}
}
