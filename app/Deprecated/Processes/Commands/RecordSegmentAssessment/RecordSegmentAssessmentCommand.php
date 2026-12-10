<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordSegmentAssessment;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Assesses an ended segment with its operation's approved pair and publishes the receipt of a valid assessment. Only
 * the assessment of a segment that ended and the replay of a finished one run it.
 *
 * @extends ProcessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class RecordSegmentAssessmentCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
