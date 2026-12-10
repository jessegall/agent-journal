<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Processes\Dtos\SegmentKey;

/**
 * One segment of a run as it travels on the wire and in the spool: its syntax node, its attempt and its operation.
 *
 * @deprecated
 */
final class RunSegment extends Dto
{
    public function __construct(
        public readonly int $node,
        public readonly int $attempt,
        public readonly string $operation,
    ) {}

    public static function of(SegmentKey $segment): self
    {
        return new self($segment->node, $segment->attempt, $segment->operation);
    }

    public function key(): SegmentKey
    {
        return new SegmentKey($this->node, $this->attempt, $this->operation);
    }
}
