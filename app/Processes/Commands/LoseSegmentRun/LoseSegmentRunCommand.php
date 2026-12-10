<?php

declare(strict_types=1);

namespace App\Processes\Commands\LoseSegmentRun;

use App\Bus\Attributes\HandledBy;
use App\Processes\ProcessCommand;

/**
 * Records that a segment of a run was lost: nothing more will come from it. Only recording a run's events and
 * reconciling lost runs run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(LoseSegmentRunHandler::class)]
final readonly class LoseSegmentRunCommand extends ProcessCommand
{
    public function __construct(public string $processRunId, public string $segmentRunId) {}
}
