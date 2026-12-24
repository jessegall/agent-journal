<?php

declare(strict_types=1);

namespace App\Engine\Machine;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;

/**
 * Divides the memory of the machine: what Docker may use, what the journal's own services need, what stays free, and
 * what is left for agents and their commands.
 */
final readonly class MachineShares
{
    /**
     * The bytes in a gigabyte.
     */
    public const int GIGABYTE = 1024 ** 3;

    /**
     * The memory a heavy command counts for, such as a test run or a build.
     */
    public const int HEAVY_COMMAND_BYTES = 1536 * 1024 ** 2;

    /**
     * The part of somebody's own computer that Docker may use, so their other programs keep the most of it.
     */
    private const float OWN_COMPUTER_PART = 5 / 12;

    /**
     * The least Docker needs on somebody's own computer to run the journal at all.
     */
    private const int OWN_COMPUTER_LEAST_BYTES = 4 * self::GIGABYTE;

    /**
     * The part of a server, or of what Docker may use, that stays free.
     */
    private const float FREE_PART = 0.1;

    /**
     * What the journal's services need beside the threads that answer requests.
     */
    private const int SERVICES_BYTES = 1638 * 1024 ** 2;

    /**
     * What one thread that answers requests needs.
     */
    private const int THREAD_BYTES = 60 * 1024 ** 2;

    /**
     * The fewest and the most threads that answer requests.
     */
    private const int THREADS_MINIMUM = 8;

    /**
     * The threads limit.
     */
    private const int THREADS_LIMIT = 32;

    /**
     * How many processors one command at a time gets.
     */
    private const int CORES_PER_COMMAND = 4;

    public function __construct(
        private MachineReader $machine,
        private ReportedMemoryCache $reports,
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * How many commands of agents run at once: one for every four processors, in at most half of the memory agents
     * have, and always one; none where the machine is unknown.
     *
     * @return Option<int>
     */
    public function commandsAtOnce(): Option
    {
        return $this->machine->cores()->flatMap(
            fn (int $cores): Option => $this->machine->memory()->map($this->commandsWithin($cores, ?)),
        );
    }

    /**
     * How many commands run at once with these processors and this memory.
     */
    private function commandsWithin(int $cores, MachineMemory $memory): int
    {
        $byCores = (int) ceil($cores / self::CORES_PER_COMMAND);
        $byMemory = intdiv($this->agentBytes($cores, $memory), 2 * self::HEAVY_COMMAND_BYTES);

        return max(1, min($byCores, $byMemory));
    }

    /**
     * What is left for agents and their commands.
     */
    private function agentBytes(int $cores, MachineMemory $memory): int
    {
        $docker = $this->dockerBytes($memory);
        $threads = min(2 * $cores, intdiv(2 * $docker, self::GIGABYTE), self::THREADS_LIMIT);
        $services = self::SERVICES_BYTES + max(self::THREADS_MINIMUM, $threads) * self::THREAD_BYTES;
        $free = max(intdiv(self::GIGABYTE, 2), (int) ($docker * self::FREE_PART));

        return max(0, $docker - $services - $free);
    }

    /**
     * What Docker may use: nearly all of a server, and a part of somebody's own computer, never more than the machine
     * Docker has there.
     */
    private function dockerBytes(MachineMemory $memory): int
    {
        if ($this->isOnServer) {
            return $memory->totalBytes - max(self::GIGABYTE, (int) ($memory->totalBytes * self::FREE_PART));
        }

        return $this->reports->totalBytes()
            ->map(self::ownComputerBytes(...))
            ->map(static fn (int $bytes): int => min($memory->totalBytes, $bytes))
            ->getOrElse($memory->totalBytes);
    }

    /**
     * What Docker may use of somebody's own computer with this much memory.
     */
    private static function ownComputerBytes(int $totalBytes): int
    {
        return max(self::OWN_COMPUTER_LEAST_BYTES, (int) ($totalBytes * self::OWN_COMPUTER_PART));
    }
}
