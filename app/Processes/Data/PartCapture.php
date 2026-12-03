<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Enums\CaptureStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * The capture state one part's output was found in when it was checked against its checksums.
 */
final class PartCapture extends Data
{
    public function __construct(
        #[Ulid]
        public readonly string $partId,
        public readonly CaptureStatus $status,
    ) {}
}
