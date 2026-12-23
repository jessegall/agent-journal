<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Data\TerminalProcessStartData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\ProcessStartOptions;
use Override;

/**
 * Runs the background processes of an agent in a terminal on its user's machine: the waiter beside it takes each
 * start and stop at its next poll, runs the command in the terminal's folder and reports with the process's own key.
 */
final readonly class TerminalProcessLauncher implements ProcessLauncher
{
    public function __construct(private TerminalProcessQueue $queue) {}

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

        $this->queue->addStart($start->actorId, $data);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        return $this->queue->outputOf($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastPrintedAt(string $actorId, string $processId): Option
    {
        return $this->queue->lastPrintedAt($processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $actorId, string $processId): void
    {
        $this->queue->addStop($actorId, $processId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopSegments(string $actorId, array $segmentIds): void
    {
        $this->queue->addSegmentStops($actorId, $segmentIds);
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
}
