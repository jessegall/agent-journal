<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos;

use App\Deprecated\Processes\Enums\OutputStream;
use App\Deprecated\Processes\Models\SegmentRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * Bytes one segment wrote to one stream, as they were read, with the time they were captured.
 *
 * @deprecated
 */
final class CapturedChunk extends Dto
{
    public function __construct(
        public readonly SegmentRun $segment,
        public readonly OutputStream $stream,
        public readonly string $bytes,
        public readonly CarbonImmutable $capturedAt,
    ) {}
}
