<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Dto\AssignedWork;
use Override;

/**
 * Runs the processes of the journal itself: it hands the work of each to the domain that does it, and reads from that
 * domain how far it is.
 */
final readonly class JournalProcessLauncher implements ProcessLauncher
{
    public function __construct(private JournalWorkReader $works) {}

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
        $work = $this->works->findWork($start->processId);

        $work->ifDefined(static fn (AssignedWork $found) => $found->start());

        return $work->isDefined();
    }

    /**
     * {@inheritDoc}
     *
     * A start that failed is always given again, as the domain leaves work that goes on already as it is.
     */
    #[Override]
    public function isHandedOver(string $actorId, string $processId): bool
    {
        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        return $this->works->findWork($processId)
            ->flatMap(static fn (AssignedWork $work): Option => $work->output());
    }

    /**
     * {@inheritDoc}
     *
     * @return None
     */
    #[Override]
    public function lastPrintedAt(string $actorId, string $processId): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     *
     * @return None
     */
    #[Override]
    public function usedMemoryOf(string $actorId, string $processId): Option
    {
        return None::create();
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
    public function stop(string $actorId, string $processId): bool
    {
        $this->works->findWork($processId)->ifDefined(static fn (AssignedWork $work) => $work->stop());

        return true;
    }

    /**
     * {@inheritDoc}
     *
     * Work of the journal has no segments.
     */
    #[Override]
    public function stopSegments(string $actorId, string $processId, array $segmentIds): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function unreportedEndOf(string $actorId, string $processId): Option
    {
        return $this->works->findWork($processId)
            ->flatMap(static fn (AssignedWork $work): Option => $work->exitCode());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isSeenRunning(string $actorId, array $ids): bool
    {
        return false;
    }
}
