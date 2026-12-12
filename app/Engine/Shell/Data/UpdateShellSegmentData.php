<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Shell\Enums\ShellSegmentSignal;
use Spatie\LaravelData\Data;

/**
 * What the segment wrapper reported about a segment, and when the journal received it.
 */
final class UpdateShellSegmentData extends Data
{
    public function __construct(
        public readonly ShellSegmentSignal $signal,
        public readonly float $at,
        public readonly int $exitCode = 0,
    ) {}
}
