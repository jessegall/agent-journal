<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Run\SegmentResult;
use Spatie\LaravelData\Dto;

/**
 * One segment of a run as its output summary shows it: where it is, how it ended, what it captured and its result.
 *
 * @deprecated
 */
final class SegmentSummary extends Dto
{
    /**
     * @param  array<string, int>  $bytes
     */
    public function __construct(
        public readonly int $node,
        public readonly int $attempt,
        public readonly string $operation,
        public readonly LifecycleStatus $lifecycle,
        public readonly SegmentEndType $end,
        public readonly int|null $code,
        public readonly CaptureStatus $capture,
        public readonly array $bytes,
        public readonly SegmentResult $result,
    ) {}
}
