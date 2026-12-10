<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\FinishSegmentRun;

use App\Deprecated\Processes\Dtos\SegmentEnd;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Records that a segment's process ended and its output drained, and marks what it captured: incomplete when its
 * output did not drain. Only recording a run's events and recording a shipped sample run it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class FinishSegmentRunCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public string $segmentRunId,
        public SegmentEnd $end,
        public bool $isDrained,
    ) {}
}
