<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordRunOutcome;

use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\ProcessCommand;

/**
 * Records a run attempt's logical result once; only stopping a run, reconciling lost runs and recording a run's events
 * run it.
 *
 * @extends ProcessCommand<null>
 *
 * @deprecated
 */
final readonly class RecordRunOutcomeCommand extends ProcessCommand
{
    public function __construct(
        public string $runId,
        public RunLogicalResult $result,
        public RunResultSource $source,
    ) {}
}
