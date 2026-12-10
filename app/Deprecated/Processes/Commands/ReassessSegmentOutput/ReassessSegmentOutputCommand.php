<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReassessSegmentOutput;

use App\Deprecated\Processes\ProcessCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A user, or the actor who ran it, replays a finished normal segment's retained output with the now active approved
 * reader: a new assessment linked to the old one, and a receipt when it is valid. The answer is the published receipt when there is one.
 *
 * @extends ProcessCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ReassessSegmentOutputCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
