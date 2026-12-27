<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Machine\Dto\MachineMemory;
use App\Engine\Machine\MachineReader;
use App\Engine\Machine\ReportedMemoryCache;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Dto\MemoryShortage;
use App\Engine\Shell\Models\Process;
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
     * @param  Process  $process
     * @return Option<MemoryShortage>
     */
    public function shortageFor(Process $process): Option
    {
        $bytes = $this->expectedBytesOf($process);

        if ($process->isJournalWork()) {
            return $this->serverShortageFor($bytes);
        }

        if ($this->reports->isShort($process->machineActorId())) {
            return new Some(new MemoryShortage($bytes, 0, isOfTerminal: true));
        }

        // A terminal on another machine than the server runs its commands there, where the server's memory says
        // nothing.
        if ($this->isOnServer && ! $process->worksInAgentContainer()) {
            return new None();
        }

        return $this->serverShortageFor($bytes);
    }

    /**
     * Whether the machine the journal runs on has the bytes free beside what new commands will still take; true where
     * its memory is unknown.
     */
    public function hasCapacityFor(int $bytes): bool
    {
        return $this->serverShortageFor($bytes)->isEmpty();
    }

    /**
     * What the machine the journal runs on is short of; none when it has the bytes free beside what new commands will still
     * take, or when that is unknown.
     *
     * @param  int  $bytes
     * @return Option<MemoryShortage>
     */
    private function serverShortageFor(int $bytes): Option
    {
        $starting = $this->startingBytes();
        $needed = $bytes + $starting;

        return $this->machine->memory()
            ->filter(static fn (MachineMemory $memory): bool => $memory->availableBytes < $needed)
            ->map(static fn (MachineMemory $memory): MemoryShortage => new MemoryShortage(
                $needed,
                $memory->availableBytes,
                startingBytes: $starting,
            ));
    }

    /**
     * What the commands that just started will still take.
     */
    private function startingBytes(): int
    {
        return Process::query()->usingQueueSlot()
            ->startedSince(now()->subSeconds(self::GROWING_SECONDS))
            ->get(['id', 'type', 'is_short', 'journal_work', 'memory_megabytes', 'repeat_key'])
            ->sum($this->expectedBytesOf(...));
    }

    /**
     * What the process will take, as far as that is known.
     */
    private function expectedBytesOf(Process $process): int
    {
        return $this->expected->memoryFor($process->expectedBytes(), $process->repeat_key)->bytes;
    }
}
