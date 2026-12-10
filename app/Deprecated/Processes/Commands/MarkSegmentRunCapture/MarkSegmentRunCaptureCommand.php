<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\MarkSegmentRunCapture;

use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Marks what one segment run captured. Only finishing a segment, verifying restored output and cleaning process output
 * run it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class MarkSegmentRunCaptureCommand extends ProcessCommand
{
    public function __construct(
        public string $processRunId,
        public string $segmentRunId,
        public CaptureStatus $status,
    ) {}
}
