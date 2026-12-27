<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessStartOptions;
use Override;

/**
 * Runs the background processes of an agent in a terminal on its user's machine: the waiter beside it takes each
 * start and stop at its next poll, runs the command in the terminal's folder and reports with the process's own key.
 */
final readonly class TerminalProcessLauncher implements ProcessLauncher
{
    public function __construct(private TerminalProcessQueue $queue, private TerminalProcessReports $reports) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalFor(string $actorId): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(ProcessStartOptions $start): bool
    {
        $data = TerminalProcessStartData::from([
            'process' => $start->processId,
            'command' => $start->command,
            'key' => $start->token,
        ]);

        $this->queue->addStart($start->runId, $data);

        return true;
    }

    /**
     * {@inheritDoc}
     *
     * A start waits until the terminal shows the process, which it does as long as it runs.
     */
    #[Override]
    public function isHandedOver(string $actorId, string $processId): bool
    {
        $waiting = $this->queue->waitingStartsOf(self::runIdOf($processId));

        return in_array($processId, $waiting, strict: true) || $this->reports->isSeenRunning($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        return $this->reports->outputOf($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastPrintedAt(string $actorId, string $processId): Option
    {
        return $this->reports->lastPrintedAt($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $actorId, string $processId): bool
    {
        return $this->queue->addStop(self::runIdOf($processId), $processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopSegments(string $actorId, string $processId, array $segmentIds): void
    {
        $this->queue->addSegmentStops(self::runIdOf($processId), $segmentIds);
    }

    /**
     * {@inheritDoc}
     *
     * The program beside the process on the user's machine reports its end until the journal takes it.
     */
    #[Override]
    public function unreportedEndOf(string $actorId, string $processId): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usedMemoryOf(string $actorId, string $processId): Option
    {
        return $this->reports->memoryOf($processId);
    }

    /**
     * {@inheritDoc}
     *
     * @return None
     */
    #[Override]
    public function usedSecondsOf(string $actorId, string $processId): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSeenRunning(string $actorId, array $ids): bool
    {
        return array_any($ids, $this->reports->isSeenRunning(...));
    }

    /**
     * The run whose waiter runs the process.
     */
    private static function runIdOf(string $processId): string
    {
        return Process::query()->whereKey($processId)->option()
            ->map(static fn (Process $process): string => $process->getRun()->machineRun()->id)
            ->getOrElse('');
    }
}
