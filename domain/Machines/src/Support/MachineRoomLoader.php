<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Shell\ProcessQueue;
use Domain\Machines\Contracts\MachineWorkSource;
use Domain\Machines\Models\Machine;
use Illuminate\Support\Collection;

/**
 * Gives each machine of a list its room.
 */
final readonly class MachineRoomLoader
{
    public function __construct(private Journal $journal) {}

    /**
     * Asks the places taken and the waiting processes once for all of the machines.
     *
     * @param  Collection<int, Machine>  $machines
     */
    public function load(Collection $machines): void
    {
        if ($machines->isEmpty()) {
            return;
        }

        $ids = $machines->map(static fn (Machine $machine): string => $machine->id)->values()->all();
        $waiting = ProcessQueue::waitingOnExecutionHosts($ids);
        $taken = [];

        foreach ($this->journal->extensions()->implementing(MachineWorkSource::class)->make() as $source) {
            foreach ($source->placesTaken($ids) as $machineId => $places) {
                $taken[$machineId] = ($taken[$machineId] ?? 0) + $places;
            }
        }

        foreach ($machines as $machine) {
            $machine->keepRoom($taken[$machine->id] ?? 0, $waiting[$machine->id] ?? 0);
        }
    }
}
