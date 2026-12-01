<?php

declare(strict_types=1);

namespace App\Support\Run;

use App\Api\Processes\ProcessApi;
use App\Mcp\Tools\OutputsReadTool;
use App\Processes\Enums\OutputStream;
use App\Processes\Exceptions\RunWithoutPart;
use App\Values\CommandReport;

/**
 * The tool call's wait on a run the host's custodian owns, until its end or its foreground deadline from its real
 * start: an end answers the run's output and exit code, the deadline moves it on under its number with a preview.
 */
final readonly class ForegroundAttachment
{
    public const string CUSTODIAN_VARIABLE = 'JOURNAL_RUN_CUSTODIAN';

    private const int PREVIEW_LINES = 20;

    private const int PREVIEW_BYTES = 4096;

    public function __construct(private ProcessApi $processes, private RunCustodian $custodian) {}

    public function report(string $runId): CommandReport
    {
        $this->custodian->submit($runId, $this->supervisorEntry($runId));
        $progress = $this->processes->readRunProgress($runId);

        if (! $progress->isTimed) {
            return $this->custodian->awaitEnd($runId)->report();
        }

        return $this->awaitDeadline($runId, $progress->foregroundSecondsLeft);
    }

    /**
     * Waits for the run's end until its foreground deadline, which counts from its first part's start: a wait that
     * began before that start ends early, so the seconds left are read again until none remain.
     */
    private function awaitDeadline(string $runId, int $secondsLeft): CommandReport
    {
        $ended = $this->custodian->awaitEndWithin($runId, max(1, $secondsLeft));

        if ($ended->isDefined()) {
            return $ended->get()->report();
        }

        $left = $this->processes->readRunProgress($runId)->foregroundSecondsLeft;

        if ($left > 0) {
            return $this->awaitDeadline($runId, $left);
        }

        return $this->moveOn($runId);
    }

    private function moveOn(string $runId): CommandReport
    {
        $number = $this->processes->moveOutput($runId)->number;

        if ($number === null) {
            return $this->custodian->awaitEnd($runId)->report();
        }

        $tail = $this->processes->readOutputTail(
            $runId,
            $this->newestPartOf($runId),
            OutputStream::Merged,
            self::PREVIEW_LINES,
        )->text;

        $preview = substr($tail, -self::PREVIEW_BYTES);

        return CommandReport::ending(0)
            ->output(addcslashes($preview, "\0..\10\13..\37\177"))
            ->line("Still running as output {$number}. You are told when it ends: read it then with "
                .OutputsReadTool::NAME.', and go on with other work meanwhile.');
    }

    /**
     * The syntax node of the part that started last, whose output is the one still running.
     */
    private function newestPartOf(string $runId): int
    {
        $newest = array_last($this->processes->readOutputSummary($runId)->parts)
            ?? throw RunWithoutPart::movedOn($runId);

        return $newest->node;
    }

    /**
     * The same run's plain supervisor, which the custodian starts without the custodian in its environment.
     *
     * @return list<string>
     */
    private function supervisorEntry(string $runId): array
    {
        return [
            PHP_BINARY,
            base_path('artisan'),
            'process:run',
            '--admission',
            $runId,
        ];
    }
}
