<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkSegmentRunCapture;

use App\Bus\Attributes\HandledBy;
use App\Processes\Enums\CaptureStatus;
use App\Processes\ProcessCommand;

/**
 * Marks what one segment run captured. Only finishing a segment, verifying restored output and cleaning process output
 * run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(MarkSegmentRunCaptureHandler::class)]
final readonly class MarkSegmentRunCaptureCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public string $segmentRunId,
        public CaptureStatus $status,
    ) {}
}
