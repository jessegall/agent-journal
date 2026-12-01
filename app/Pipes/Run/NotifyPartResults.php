<?php

declare(strict_types=1);

namespace App\Pipes\Run;

use App\Api\Processes\ProcessApi;
use App\Bus\Contracts\Pipe;
use App\Processes\Run\PartResult;
use App\Support\Run\SupervisedRun;
use App\Values\CommandReport;

/**
 * Reports the output number and each part's result as the receipt gate answers it, never a pass read from the exit.
 */
final readonly class NotifyPartResults implements Pipe
{
    public function __construct(private ProcessApi $processes) {}

    public function handle(SupervisedRun $run): CommandReport
    {
        $report = $run->report;

        // A run that went on under a number answers no one here: reading its summary would count as its agent's read
        // and settle the notice that its output ended before the agent saw it.
        if ($this->processes->readRunProgress($run->runId)->hasMovedOn) {
            return $report;
        }

        $summary = $this->processes->readOutputSummary($run->runId);
        // The agent's shell printed every byte of a run that ended within its wait.
        $this->processes->recordShownOutput($run->runId);

        foreach ($summary->parts as $part) {
            $result = PartResult::fromAnswer($part->partSummary)->describe();

            if ($result !== '') {
                $report = $report->line("{$part->operation} (run {$run->runId}): {$result}");
            }
        }

        return $report;
    }
}
