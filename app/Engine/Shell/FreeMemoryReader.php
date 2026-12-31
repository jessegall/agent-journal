<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\MachineShares;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\LineShortage;
use App\Engine\Shell\Dto\ProcessMemoryNeed;
use App\Engine\Shell\Enums\LineShortageCause;
use Illuminate\Container\Attributes\Config;

/**
 * Reads whether the machine a waiting command starts on has the memory free that it needs.
 */
final readonly class FreeMemoryReader
{
    /**
     * The seconds after its start in which a program has not taken its memory yet, so what it needs still counts; a
     * command that was measured before counts for as long as it runs.
     */
    public const int GROWING_SECONDS = 60;

    public function __construct(
        private MachineReader $machine,
        private ReportedMemoryCache $reports,
        private ExpectedMemoryReader $expected,
        private ProcessMachineResolver $machines,
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * What the waiting command is short of; none when there is room for it, or when that is unknown.
     *
     * @param  ProcessMemoryNeed  $need
     * @param  StartingCommands  $starting
     * @return Option<LineShortage>
     */
    public function shortageFor(ProcessMemoryNeed $need, StartingCommands $starting): Option
    {
        foreach ($need->terminalActorId as $actorId) {
            if ($this->reports->isShort($actorId)) {
                $neededBytes = $starting->expectedBytes($need->estimate, $need->repeatKey);

                return new Some(new LineShortage(LineShortageCause::TerminalMemory, $neededBytes));
            }

            if ($this->isOnServer && ! $need->worksInContainer) {
                return new None();
            }
        }

        $bytes = $starting->expectedBytes($need->estimate, $need->repeatKey);

        return $this->serverShortageFor($bytes, $starting);
    }

    /**
     * The memory running commands still take, for the next round of reservations.
     */
    public function startingCommands(): StartingCommands
    {
        return new StartingCommands($this->expected, $this->machines, $this->isOnServer);
    }

    /**
     * Whether the machine the journal runs on has the bytes free beside what running commands will still take; true where
     * its memory is unknown.
     */
    public function hasCapacityFor(int $bytes): bool
    {
        return $this->serverShortageFor($bytes, $this->startingCommands())->isEmpty();
    }

    /**
     * Whether the machine the journal runs on has the memory for one agent more. Up to the least number of agents that is
     * to work at once its free swap counts too, so a small server works on more than one chat at a time.
     *
     * @param  int  $working  how many agents work now
     * @param  int  $growing  how many of them started so recently that their memory is not taken yet
     * @return bool
     */
    public function hasCapacityForAgent(int $working, int $growing = 0): bool
    {
        $bytes = ($growing + 1) * MachineShares::STARTING_AGENT_BYTES;

        if ($working < MachineShares::AGENTS_MINIMUM) {
            return $this->hasCapacityWithSwapFor($bytes);
        }

        return $this->hasCapacityFor($bytes);
    }

    /**
     * Whether free memory and free swap together hold the bytes beside what running commands will still take; true where
     * the memory of the machine is unknown.
     */
    private function hasCapacityWithSwapFor(int $bytes): bool
    {
        $neededBytes = $bytes + $this->startingCommands()->bytes();

        return $this->machine->memory()
            ->map(static fn (MachineMemory $memory): int => $memory->availableBytes + $memory->freeSwapBytes)
            ->map(static fn (int $freeBytes): bool => $freeBytes >= $neededBytes)
            ->getOrElse(true);
    }

    /**
     * What the machine the journal runs on is short of; none when it has the bytes free beside what running commands will
     * still take, or when that is unknown.
     *
     * @param  int  $bytes
     * @param  StartingCommands  $starting
     * @return Option<LineShortage>
     */
    private function serverShortageFor(int $bytes, StartingCommands $starting): Option
    {
        foreach ($this->machine->memory() as $memory) {
            $startingBytes = $starting->bytes();
            $neededBytes = $bytes + $startingBytes;

            if ($memory->availableBytes < $neededBytes) {
                return new Some(new LineShortage(
                    LineShortageCause::ContainerMemory,
                    $neededBytes,
                    $memory->availableBytes,
                    startingBytes: $startingBytes,
                ));
            }
        }

        return new None();
    }
}
