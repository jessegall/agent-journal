<?php

declare(strict_types=1);

namespace Domain\Machines\Contracts;

/**
 * The work another domain has on a machine.
 */
interface MachineWorkSource
{
    /**
     * The places that work takes now on each of the machines; one without any is left out.
     *
     * @param  list<string>  $machineIds
     * @return array<string, int>
     */
    public function placesTaken(array $machineIds): array;

    /**
     * The ids of the driver runs whose credentials belong to the machine.
     *
     * @param  string  $machineId
     * @return iterable<int, string>
     */
    public function runIds(string $machineId): iterable;

    /**
     * The event groups after which the places taken may differ.
     *
     * @return list<class-string>
     */
    public function roomSignals(): array;
}
