<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\MachineReader;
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
     * The seconds after its start in which a command has not taken its memory yet, so what it needs still counts.
     */
    public const int GROWING_SECONDS = 60;

    public function __construct(
        private MachineReader $machine,
        private ReportedMemoryCache $reports,
        private ExpectedMemoryReader $expected,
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
     * The memory of starting commands for the next round of reservations.
     */
    public function startingCommands(): StartingCommands
    {
        return new StartingCommands($this->expected);
    }

    /**
     * Whether the machine the journal runs on has the bytes free beside what new commands will still take; true where
     * its memory is unknown.
     */
    public function hasCapacityFor(int $bytes): bool
    {
        return $this->serverShortageFor($bytes, $this->startingCommands())->isEmpty();
    }

    /**
     * What the machine the journal runs on is short of; none when it has the bytes free beside what new commands will still
     * take, or when that is unknown.
     *
     * @param  int  $bytes
     * @param  StartingCommands  $starting
     * @return Option<LineShortage>
     */
    private function serverShortageFor(int $bytes, StartingCommands $starting): Option
    {
        $startingBytes = $starting->bytes();
        $neededBytes = $bytes + $startingBytes;

        return $this->machine->memory()
            ->filter(static fn (MachineMemory $memory): bool => $memory->availableBytes < $neededBytes)
            ->map(static fn (MachineMemory $memory): LineShortage => new LineShortage(
                LineShortageCause::ContainerMemory,
                $neededBytes,
                $memory->availableBytes,
                startingBytes: $startingBytes,
            ));
    }
}
