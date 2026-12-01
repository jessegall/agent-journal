<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Agents\Drivers\Contracts\ProcessDriver;
use Carbon\CarbonImmutable;

/**
 * One worker's hold of one process: its generation, its process driver, where it read the process's feed and its
 * runtime's turn requests up to, and when it last renewed its lease.
 */
final class DriverWork
{
    private const int NANOSECONDS_PER_MS = 1_000_000;

    /**
     * The most wakes a worker handles in one second; real work wakes it a few times a second at most, so more is a
     * cycle feeding itself.
     */
    public const int WAKES_PER_SECOND_LIMIT = 20;

    private const int SECOND_IN_NANOSECONDS = 1_000_000_000;

    private int $wakeWindowStartedAtNanoseconds = 0;

    private int $wakesInWindow = 0;

    private bool $isOverPaceReported = false;

    /**
     * @param  array<string, string>  $cursors  stream key => cursor
     */
    public function __construct(
        public readonly string $processId,
        public readonly int $generation,
        public readonly ProcessDriver $driver,
        public readonly CarbonImmutable $startedAt,
        private array $cursors,
        private int $renewedAtNanoseconds,
    ) {}

    /**
     * @return array<string, string>
     */
    public function cursors(): array
    {
        return $this->cursors;
    }

    public function advance(string $stream, string $cursor): void
    {
        $this->cursors[$stream] = $cursor;
    }

    /**
     * Whether the worker's lease is due again, by the process's own clock, so a step asks the database nothing.
     */
    public function isLeaseDue(int $nanoseconds): bool
    {
        return $nanoseconds - $this->renewedAtNanoseconds >= DriverWorker::RENEW_MS * self::NANOSECONDS_PER_MS;
    }

    public function renew(int $nanoseconds): void
    {
        $this->renewedAtNanoseconds = $nanoseconds;
    }

    /**
     * Counts a wake the worker handles and answers whether it went past the most wakes of one second.
     */
    public function isOverPaceAfterWake(int $nanoseconds): bool
    {
        if ($nanoseconds - $this->wakeWindowStartedAtNanoseconds >= self::SECOND_IN_NANOSECONDS) {
            $this->wakeWindowStartedAtNanoseconds = $nanoseconds;
            $this->wakesInWindow = 0;
        }

        $this->wakesInWindow++;

        return $this->wakesInWindow > self::WAKES_PER_SECOND_LIMIT;
    }

    /**
     * Whether the pace is reported now: once for the worker's whole life, so a cycle that keeps going does not flood
     * the log.
     */
    public function shouldReportOverPace(): bool
    {
        if ($this->isOverPaceReported) {
            return false;
        }

        $this->isOverPaceReported = true;

        return true;
    }
}
