<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Run;

use App\Bus\Contracts\Pipe;
use App\Processes\Data\CommandReport;
use App\Support\Run\FetchedAdmission;

/**
 * Reports that the run started before; nothing starts again.
 */
final readonly class NotifyAlreadyStarted implements Pipe
{
    public function handle(FetchedAdmission $admission): CommandReport
    {
        return CommandReport::ending(0)->line("Run {$admission->runId} already started; nothing was started again.");
    }
}
