<?php

declare(strict_types=1);

namespace Domain\Machines;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Machines\Commands\RecordMachineReport\RecordMachineReportCommand;
use Domain\Machines\Data\MachineStateData;
use Domain\Machines\Dto\MachineReport;
use Domain\Machines\Models\Machine;
use Domain\Machines\Resources\MachineResource;
use Override;
use SensitiveParameter;

/**
 * The reads of the machines for other domains, and the report of one.
 */
final readonly class MachinesApi implements Contracts\MachinesApi
{
    /**
     * @use AccessesResources<Machine, MachineResource, MachineFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function report(
        string $machineId,
        #[SensitiveParameter] string $key,
        string $workerId,
        array $drivers,
        int $memoryMegabytes,
        int $freeMemoryMegabytes,
        int $freeDiskMegabytes,
        Option $agentsAtOnce = new None(),
    ): MachineReport
    {
        $state = MachineStateData::new(
            $workerId,
            $drivers,
            $memoryMegabytes,
            $freeMemoryMegabytes,
            $freeDiskMegabytes,
            $agentsAtOnce,
        );

        return $this->commands->dispatch(new RecordMachineReportCommand($machineId, $key, $state));
    }

    /**
     * The query of every machine.
     */
    #[Override]
    private function records(): ModelQuery
    {
        return Machine::query();
    }

    /**
     * The filters that leave nothing out.
     */
    #[Override]
    private function unfiltered(): MachineFilters
    {
        return MachineFilters::all();
    }
}
