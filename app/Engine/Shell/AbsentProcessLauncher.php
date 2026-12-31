<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Override;

/**
 * The launcher of a place no domain gives now: nothing starts, is read or stops there, so what ran there ends with an
 * unknown end once its stop is overdue.
 */
final readonly class AbsentProcessLauncher implements ProcessLauncher
{
    #[Override]
    public function refusalFor(string $actorId): Option
    {
        return new Some(__('core.engine.shell.process_refused.no_place'));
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
        return false;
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
