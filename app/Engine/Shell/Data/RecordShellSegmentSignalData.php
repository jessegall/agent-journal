<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;

/**
 * What the segment wrapper reported about a segment, and when the journal received it.
 */
final class RecordShellSegmentSignalData extends JournalData
{
    public function __construct(
        public readonly ShellSegmentSignal $signal,
        public readonly float $at,
        public readonly int $exitCode = 0,
    ) {}
}
