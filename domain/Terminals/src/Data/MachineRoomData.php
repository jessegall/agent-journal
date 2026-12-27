<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Reserved places and the resources available to one machine.
 */
#[TypeScript]
final class MachineRoomData extends JournalData
{
    private const int START_MEMORY_MEGABYTES = 1024;

    public function __construct(
        public readonly int $agents,
        public readonly int $agentsAtOnce,
        public readonly int $freeMemoryMegabytes,
        public readonly int $waitingProcesses,
    ) {}

    /**
     * The places left for another agent.
     */
    public function freePlaces(): int
    {
        return max(0, $this->agentsAtOnce - $this->agents);
    }

    /**
     * Whether an agent fits and has enough memory to start.
     */
    public function hasRoom(): bool
    {
        return $this->freePlaces() > 0 && $this->hasMemory();
    }

    /**
     * Whether the last reading allows another driver to start.
     */
    public function hasMemory(): bool
    {
        return $this->freeMemoryMegabytes >= self::START_MEMORY_MEGABYTES;
    }

    /**
     * Sorts the roomier machine first, then the one with more free memory and the shorter process line.
     */
    public function compare(MachineRoomData $other): int
    {
        return [$other->freePlaces(), $other->freeMemoryMegabytes, $this->waitingProcesses]
            <=> [$this->freePlaces(), $this->freeMemoryMegabytes, $other->waitingProcesses];
    }
}
