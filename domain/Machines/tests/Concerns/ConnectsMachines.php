<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use Domain\Machines\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\ConnectMachineData;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;

/**
 * Creates machine connections through the commands that the browser and worker use.
 */
trait ConnectsMachines
{
    /**
     * A pending machine with an open line.
     */
    protected function offerMachine(): Machine
    {
        $this->dispatch(new OfferMachineCommand());

        return Machine::query()->waitingOnLine()->latest('id')->firstOrFail();
    }

    /**
     * The command that a machine's confirmation sends.
     */
    protected function connectMachineCommand(
        Machine $machine,
        string $code,
        string $name = 'Laptop 2',
    ): ConnectMachineCommand {
        $key = $this->machineKey($machine->id);
        $digest = hash('sha256', $key);
        $data = ConnectMachineData::new($name, $digest);

        return new ConnectMachineCommand($machine->id, $code, $data);
    }

    /**
     * A machine just connected as the current user.
     */
    protected function connectedMachine(string $name = 'Laptop 2'): MachineResource
    {
        $machine = $this->offerMachine();
        $code = $machine->oneTimeCode()->get();
        $command = $this->connectMachineCommand($machine, $code, $name);

        return $this->dispatch($command);
    }

    /**
     * The key a test worker uses for its machine.
     */
    protected function machineKey(string $machineId): string
    {
        return hash('sha256', 'fixture '.$machineId);
    }

    /**
     * A connected machine that checked in with Codex available.
     */
    protected function onlineMachine(string $name = 'Laptop 2'): MachineResource
    {
        $machine = $this->connectedMachine($name);
        $report = $this->machineReading(str_repeat('a', 32));
        $state = MachineStateData::validateAndCreate($report);
        $key = $this->machineKey($machine->id);
        $this->dispatch(new RecordMachineReportCommand($machine->id, $key, $state));

        return $machine;
    }

    /**
     * @param  string  $workerId
     * @return array{workerId: string, drivers: list<string>, memoryMegabytes: int, freeMemoryMegabytes: int, freeDiskMegabytes: int}
     */
    protected function machineReading(string $workerId): array
    {
        return [
            'workerId' => $workerId,
            'drivers' => ['codex'],
            'memoryMegabytes' => 16384,
            'freeMemoryMegabytes' => 12000,
            'freeDiskMegabytes' => 50000,
        ];
    }
}
