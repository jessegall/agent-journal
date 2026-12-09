<?php

declare(strict_types=1);

namespace App\Processes\Commands\RecordRunOutcome;

use App\Bus\Attributes\HandledBy;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\ProcessCommand;

/**
 * Records a run attempt's logical result once; only stopping a run, reconciling lost runs and recording a run's events
 * run it.
 *
 * @extends ProcessCommand<null>
 */
#[HandledBy(RecordRunOutcomeHandler::class)]
final readonly class RecordRunOutcomeCommand extends ProcessCommand
{
    public function __construct(
        public string $runId,
        public RunLogicalResult $result,
        public RunResultSource $source,
    ) {}
}
