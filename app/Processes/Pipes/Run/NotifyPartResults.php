<?php

declare(strict_types=1);

namespace App\Processes\Pipes\Run;

use App\Api\Processes\OutputSummary;
use App\Api\Processes\PartSummary;
use App\Api\Processes\ProcessApi;
use App\Bus\Contracts\Pipe;
use App\Processes\Data\CommandReport;
use App\Processes\Run\PartResult;
use App\Processes\Support\Run\SupervisedRun;

/**
 * Reports the output number and each part's result as the receipt gate answers it, never a pass read from the exit.
 */
final readonly class NotifyPartResults implements Pipe
{
    /**
     * How long the pipe waits between two looks at a run whose readers are still reading.
     */
    private const int READ_CHECK_MICROSECONDS = 250_000;

    public function __construct(private ProcessApi $processes) {}

    public function handle(SupervisedRun $run): CommandReport
    {
        $report = $run->report;

        // A run that went on under a number answers no one here: reading its summary would count as its agent's read
        // and settle the notice that its output ended before the agent saw it.
        if ($this->processes->readRunProgress($run->runId)->hasMovedOn) {
            return $report;
        }

        $summary = $this->summaryOnceRead($run->runId);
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

    /**
     * The run's summary once no part's reader is still reading, or as it stands when the run's reader deadline passed:
     * a quick command waits only its readers' allowance after it ended.
     */
    private function summaryOnceRead(string $runId): OutputSummary
    {
        $summary = $this->processes->readOutputSummary($runId);

        while ($this->isStillRead($summary) && $this->processes->readRunProgress($runId)->readerSecondsLeft > 0) {
            usleep(self::READ_CHECK_MICROSECONDS);
            $summary = $this->processes->readOutputSummary($runId);
        }

        return $summary;
    }

    private function isStillRead(OutputSummary $summary): bool
    {
        return array_any(
            $summary->parts,
            fn (PartSummary $part) => PartResult::fromAnswer($part->partSummary)->isReading(),
        );
    }
}
