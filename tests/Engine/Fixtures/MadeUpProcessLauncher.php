<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\ProcessStartOptions;
use Override;

/**
 * The launcher of a made-up machine, which takes every start and keeps it.
 */
final class MadeUpProcessLauncher implements ProcessLauncher
{
    /**
     * @var list<ProcessStartOptions>
     */
    public array $starts = [];

    #[Override]
    public function refusalFor(string $actorId): Option
    {
        return new None();
    }

    #[Override]
    public function start(ProcessStartOptions $start): bool
    {
        $this->starts[] = $start;

        return true;
    }

    #[Override]
    public function isHandedOver(string $actorId, string $processId): bool
    {
        return false;
    }

    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        return new None();
    }

    #[Override]
    public function lastPrintedAt(string $actorId, string $processId): Option
    {
        return new None();
    }

    #[Override]
    public function usedSecondsOf(string $actorId, string $processId): Option
    {
        return new None();
    }

    #[Override]
    public function usedMemoryOf(string $actorId, string $processId): Option
    {
        return new None();
    }

    #[Override]
    public function stop(string $actorId, string $processId): bool
    {
        return true;
    }

    #[Override]
    public function stopSegments(string $actorId, string $processId, array $segmentIds): void {}

    #[Override]
    public function unreportedEndOf(string $actorId, string $processId): Option
    {
        return new None();
    }

    #[Override]
    public function isSeenRunning(string $actorId, array $ids): bool
    {
        return false;
    }
}
