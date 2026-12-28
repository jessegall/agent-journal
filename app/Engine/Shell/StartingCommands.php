<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Models\Process;

/**
 * Keeps the memory still needed by recently started commands and reservations made during one fill of the queue.
 */
final class StartingCommands
{
    /**
     * The bytes still needed, once read.
     *
     * @var Option<int>
     */
    private Option $bytes;

    /**
     * The memory needed for each repeat key and estimate.
     *
     * @var array<string, array<int, int>>
     */
    private array $estimates = [];

    public function __construct(private readonly ExpectedMemoryReader $expected)
    {
        $this->bytes = new None();
    }

    /**
     * The total memory needed by commands that have yet to settle.
     */
    public function bytes(): int
    {
        if ($this->bytes->isEmpty()) {
            $since = now()->subSeconds(FreeMemoryReader::GROWING_SECONDS);

            $starting = Process::query()->usingQueueSlot()->startedSince($since)
                ->get(['id', 'type', 'is_short', 'journal_work', 'memory_megabytes', 'repeat_key']);

            $this->bytes = new Some($starting->sum(fn (Process $process): int => $this->expectedBytes(
                $process->expectedBytes(),
                $process->repeat_key,
            )));
        }

        return $this->bytes->get();
    }

    /**
     * Includes a new reservation in the total if it has already been read.
     *
     * @param  int  $estimate
     * @param  Option<string>  $repeatKey
     * @return void
     */
    public function recordReservation(int $estimate, Option $repeatKey = new None()): void
    {
        foreach ($this->bytes as $bytes) {
            $this->bytes = new Some($bytes + $this->expectedBytes($estimate, $repeatKey));
        }
    }

    /**
     * What the process will take, using the same measurement for commands with the same repeat key and estimate.
     *
     * @param  int  $estimate
     * @param  Option<string>  $repeatKey
     * @return int
     */
    public function expectedBytes(int $estimate, Option $repeatKey = new None()): int
    {
        foreach ($repeatKey as $key) {
            return $this->estimates[$key][$estimate] ??= $this->expected->memoryFor($estimate, $repeatKey)->bytes;
        }

        return $estimate;
    }
}
