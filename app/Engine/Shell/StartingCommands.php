<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Models\Process;
use Carbon\CarbonInterface;

/**
 * Keeps the memory running commands still take, and the reservations made during one fill of the queue.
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

    public function __construct(
        private readonly ExpectedMemoryReader $expected,
        private readonly ProcessMachineResolver $machines,
        private readonly bool $isOnServer,
    ) {
        $this->bytes = new None();
    }

    /**
     * The total memory that running commands will still take.
     */
    public function bytes(): int
    {
        if ($this->bytes->isEmpty()) {
            $since = now()->subSeconds(FreeMemoryReader::GROWING_SECONDS);
            $running = Process::query()->usingQueueSlot()->withoutOutput()->withMachineRuns()->get();
            $measured = $this->expected->measuredBytesOf($running);

            $this->bytes = new Some($running->sum(
                fn (Process $process): int => $this->stillTakenBy($process, $measured, $since),
            ));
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

    /**
     * What the running command will still take: for one that was measured before, that minus what it holds, and for any
     * other its estimate until it has had the time to take it.
     *
     * @param  Process  $process
     * @param  array<string, int>  $measured  what each measured command takes, by the id of its process
     * @param  CarbonInterface  $since  after which a command is still starting
     * @return int
     */
    private function stillTakenBy(Process $process, array $measured, CarbonInterface $since): int
    {
        $isStarting = $process->isStartedAfter($since);

        foreach (Option::fromArraysValue($measured, $process->id) as $bytes) {
            if (! $isStarting && ! $process->runsOnJournalMachine($this->isOnServer)) {
                return 0;
            }

            $held = $this->machines->at($process->location())
                ->usedMemory()
                ->map(static fn (UsedMemoryData $memory): int => $memory->bytes)
                ->getOrElse(0);

            return max(0, $bytes - $held);
        }

        if ($isStarting) {
            return $process->expectedBytes();
        }

        return 0;
    }
}
