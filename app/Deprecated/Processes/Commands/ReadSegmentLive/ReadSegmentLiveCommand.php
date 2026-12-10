<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReadSegmentLive;

use App\Deprecated\Processes\Data\LiveSegmentInterpretation;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Reads a segment's newly committed output with its approved reader from the reader's last position; the result is
 * provisional and never a final assessment.
 *
 * @extends ProcessCommand<LiveSegmentInterpretation>
 *
 * @deprecated
 */
final readonly class ReadSegmentLiveCommand extends ProcessCommand
{
    public function __construct(public string $segmentRunId) {}
}
