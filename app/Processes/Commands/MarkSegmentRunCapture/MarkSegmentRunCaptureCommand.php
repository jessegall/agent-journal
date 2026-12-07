<?php

declare(strict_types=1);

namespace App\Processes\Commands\MarkSegmentRunCapture;

use App\Processes\Enums\CaptureStatus;
use App\Processes\ProcessCommand;

/**
 * Marks what one segment run captured. Only VerifyRestoredOutput, RecordShippedSample run it.
 *
 * @extends ProcessCommand<null>
 */
final readonly class MarkSegmentRunCaptureCommand extends ProcessCommand
{
    public function __construct(public string $segmentRunId, public CaptureStatus $status) {}
}
