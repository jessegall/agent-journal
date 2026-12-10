<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * Which reading of a segment a live update carries: the reader revision and assessment it shows, and how far the reader
 * consumed each stream, so a client applies a newer reading and never mixes two.
 *
 * @deprecated
 */
final class SegmentProjection extends Data
{
    /**
     * @param  array<string, int>  $offsets
     */
    public function __construct(
        #[Ulid]
        public readonly string $segmentRunId,
        #[Ulid]
        public readonly string $readerRevisionId,
        #[Ulid]
        public readonly string $resultId,
        public readonly array $offsets,
    ) {}
}
