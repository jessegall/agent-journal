<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Enums\CaptureStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The capture state one segment's output was found in when it was checked against its checksums.
 *
 * @deprecated
 */
final class SegmentCapture extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $segmentId,
        public readonly CaptureStatus $status,
    ) {}
}
