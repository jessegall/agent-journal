<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordSegmentAssessment;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;
use App\Support\Data\RecordIdentity;

/**
 * Assesses an ended segment with its operation's approved pair and publishes the receipt of a valid assessment. Only
 * the assessment of a segment that ended and the replay of a finished one run it.
 *
 * @extends ProcessCommand<RecordIdentity>
 */
#[HandledBy(RecordSegmentAssessmentHandler::class)]
final readonly class RecordSegmentAssessmentCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
