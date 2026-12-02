<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Enums\OutputStream;
use App\Processes\Models\PartRun;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Dto;

/**
 * Bytes one part wrote to one stream, as they were read, with the time they were captured.
 */
final class CapturedChunk extends Dto
{
    public function __construct(
        public readonly PartRun $part,
        public readonly OutputStream $stream,
        public readonly string $bytes,
        public readonly CarbonImmutable $capturedAt,
    ) {}
}
