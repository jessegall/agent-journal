<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\ProcessStartOptions;
use Override;

/**
 * The processes of a made-up turn: none starts, and a stop has nothing to end, so no container is reached.
 */
final readonly class QuietProcessLauncher implements ProcessLauncher
{
    #[Override]
    public function refusalFor(string $actorId): Option
    {
        return new None();
    }

    #[Override]
    public function start(ProcessStartOptions $start): bool
    {
        return false;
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
