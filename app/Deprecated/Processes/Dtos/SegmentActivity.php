<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What any running or ended segment shows without a reader: its name, its lifecycle as a
 * user reads it, the seconds it has run, the bytes of each stream, when it last wrote, and its latest line. It never
 * states a pass, a failure, a count or a percent.
 *
 * @deprecated
 */
final class SegmentActivity extends Dto
{
    /**
     * @param  array<string, int>  $bytes  stream => bytes captured
     */
    public function __construct(
        #[Ulid]
        public readonly string $segmentRunId,
        public readonly string $name,
        public readonly string $lifecycle,
        public readonly int $elapsedSeconds,
        public readonly array $bytes,
        public readonly string $lastActivityAt,
        public readonly string|null $latestLine = null,
    ) {}
}
