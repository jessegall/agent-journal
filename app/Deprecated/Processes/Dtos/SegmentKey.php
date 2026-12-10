<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Names one attempt of one segment of a run wherever it is reported: the syntax node, the attempt number and the
 * operation it runs. The host and the server agree on it without sharing a database row.
 *
 * @deprecated
 */
final class SegmentKey extends Dto
{
    public function __construct(
        public readonly int $node,
        public readonly int $attempt,
        public readonly string $operation,
    ) {}

    public function segmentId(): string
    {
        return "node-{$this->node}";
    }

    public function name(): string
    {
        return "{$this->segmentId()}#{$this->attempt}";
    }
}
