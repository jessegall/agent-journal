<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;

/**
 * One time a segment of a shell line ran: when it started and, once it stopped, when that was and with which code.
 */
final class ShellSegmentRunData extends JournalData
{
    /**
     * @param  string  $segment  the id of the segment
     * @param  float  $startedAt  seconds since the epoch
     * @param  Option<float>  $stoppedAt  seconds since the epoch; none while it runs
     * @param  int  $exitCode
     */
    public function __construct(
        public readonly string $segment,
        public readonly float $startedAt,
        public readonly Option $stoppedAt,
        public readonly int $exitCode = 0,
    ) {}
}
