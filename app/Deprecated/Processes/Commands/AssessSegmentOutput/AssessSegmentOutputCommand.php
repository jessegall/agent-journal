<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\AssessSegmentOutput;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * Interprets an ended segment's output with the approved reader of its operation, validates it and publishes its result
 * receipt or says why there is none. The answer is the published receipt when there is one.
 *
 * @extends ProcessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class AssessSegmentOutputCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
