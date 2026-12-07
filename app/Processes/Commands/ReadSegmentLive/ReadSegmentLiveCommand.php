<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReadSegmentLive;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Data\LiveSegmentInterpretation;
use App\Processes\Policies\ProcessPolicy;
use App\Processes\ProcessCommand;

/**
 * Reads a segment's newly committed output with its approved reader from the reader's last position; the result is
 * provisional and never a final assessment.
 *
 * @extends ProcessCommand<LiveSegmentInterpretation>
 */
#[HandledBy(ReadSegmentLiveHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::Read)]
final readonly class ReadSegmentLiveCommand extends ProcessCommand
{
    public function __construct(public string $segmentRunId) {}
}
