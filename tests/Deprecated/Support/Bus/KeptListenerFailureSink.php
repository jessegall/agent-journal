<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Bus\Contracts\CommittedListenerFailureReporter;
use App\Deprecated\Bus\Exceptions\CommittedFactListenerFailed;
use RuntimeException;

/**
 * A sink that keeps every failure handed to it, and whose first reports fail as a broken report store would.
 */
final class KeptListenerFailureSink implements CommittedListenerFailureReporter
{
    /**
     * Every failure handed to the sink, the ones whose report failed included.
     *
     * @var list<CommittedFactListenerFailed>
     */
    public array $taken = [];

    public function __construct(private readonly int $failingReports = 0) {}

    public function take(CommittedFactListenerFailed $failure): void
    {
        $this->taken[] = $failure;

        if (count($this->taken) <= $this->failingReports) {
            throw new RuntimeException('The report store is down.');
        }
    }
}
