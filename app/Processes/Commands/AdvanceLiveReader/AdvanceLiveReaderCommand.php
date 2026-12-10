<?php

declare(strict_types=1);

namespace App\Processes\Commands\AdvanceLiveReader;

use App\Bus\Attributes\HandledBy;
use App\Processes\Data\LiveSegmentInterpretation;
use App\Processes\ProcessCommand;

/**
 * Reads a segment on from its live position with its approved reader and answers the position's interpretation; a
 * segment with no reader answers nothing. Only reading a segment live and catching up missed output run it.
 *
 * @extends ProcessCommand<LiveSegmentInterpretation>
 */
#[HandledBy(AdvanceLiveReaderHandler::class)]
final readonly class AdvanceLiveReaderCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
