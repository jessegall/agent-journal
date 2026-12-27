<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Concerns;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Dto\AgentStartOptions;
use Domain\Core\Agents\Dto\MachineAgentStart;
use Domain\Terminals\Commands\ConnectMachine\ConnectMachineCommand;
use Domain\Terminals\Commands\OfferMachine\OfferMachineCommand;
use Domain\Terminals\Commands\ReportMachine\ReportMachineCommand;
use Domain\Terminals\Commands\StartMachineAgent\StartMachineAgentCommand;
use Domain\Terminals\Data\ConnectMachineData;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Resources\MachineResource;

/**
 * Creates machine connections through the commands that the browser and worker use.
 */
trait OffersMachines
{
    /**
     * A pending machine with an open line.
     */
    protected function offerMachine(): Machine
    {
        $receipt = $this->dispatch(new OfferMachineCommand());

        return Machine::query()->withOpenCode($receipt->code)->firstOrFail();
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
        $reading = MachineReadingData::validateAndCreate($report);
        $key = $this->machineKey($machine->id);
        $this->dispatch(new ReportMachineCommand($machine->id, $key, $reading));

        return $machine;
    }

    /**
     * The start request of a parent that wants a copy on the given machine.
     */
    protected function startOnMachine(MachineResource $machine, DriverRunContract $parent): StartMachineAgentCommand
    {
        $options = new AgentStartOptions(new CodexAccountProvider(), 'gpt-6-luna', 'low', 'Reader', true);
        $start = new MachineAgentStart($machine->name->get(), $parent->origin(), $options);

        return new StartMachineAgentCommand($machine->id, $start);
    }

    /**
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
