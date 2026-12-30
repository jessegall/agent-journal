<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Settings;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\Dto\ProcessMemory;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the memory of a process: what it needs while it waits, and then the most it held.
 */
#[Scoped]
final readonly class ProcessMemoryReader
{
    public function __construct(
        private ExpectedMemoryReader $expected,
        private ProcessMachineResolver $machines,
        private Settings $settings,
    ) {}

    /**
     * The memory of each process as it stands now, by its id. One that nothing measured is left out.
     *
     * @param  Collection<int, Process>  $processes
     * @return array<string, ProcessMemory>
     */
    public function memoriesOf(Collection $processes): array
    {
        $memories = [];

        foreach ($processes as $process) {
            foreach ($this->memoryOf($process) as $memory) {
                $memories[$process->id] = $memory;
            }
        }

        return $memories;
    }

    /**
     * The memory of the process as it stands now; none when nothing measured it, or when no process waits for memory.
     *
     * @param  Process  $process
     * @return Option<ProcessMemory>
     */
    private function memoryOf(Process $process): Option
    {
        if ($process->status->is(ProcessStatus::Queued)) {
            return $this->neededBy($process);
        }

        return $this->usedMemoryOf($process)->map(ProcessMemory::used(...));
    }

    /**
     * What the process that waits needs.
     *
     * @param  Process  $process
     * @return Option<ProcessMemory>
     */
    private function neededBy(Process $process): Option
    {
        if (! $this->settings->isOn(ProcessQueue::WAITS_FOR_MEMORY)) {
            return new None();
        }

        $expected = $this->expected->memoryFor($process->expectedBytes(), $process->repeat_key);

        return new Some(ProcessMemory::needed($expected, $process->memory_megabytes->isDefined()));
    }

    /**
     * The memory in use where the process waits or runs.
     *
     * @param  Process  $process
     * @return Option<UsedMemoryData>
     */
    private function usedMemoryOf(Process $process): Option
    {
        if (! $process->status->isPending()) {
            return $process->usedMemory();
        }

        return $this->machines->at($process->location())->usedMemory();
    }
}
